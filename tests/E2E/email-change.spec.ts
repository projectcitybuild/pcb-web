import { expect, type Page } from '@playwright/test'
import { createAccount } from './support/app'
import { expectPath, logIn, submitLogin, test } from './support/auth'
import { waitForEmailChangeLink, waitForMail } from './support/mail'

/** Changes a member's email address through the link sent to the new one. */

async function requestChange(page: Page, newEmail: string, password: string): Promise<void> {
    await page.goto('/account/settings/email')
    await page.getByLabel('Email address').fill(newEmail)
    await page.getByLabel('Current password').fill(password)
    await page.getByRole('button', { name: 'Update email address' }).click()
}

async function expectCurrentEmail(page: Page, email: string): Promise<void> {
    await page.goto('/account/settings/email')
    await expect(page.getByLabel('Email address')).toHaveValue(email)
}

test('the address changes once the link sent to the new one is opened', async ({ page }) => {
    const account = createAccount()
    const newEmail = `new-${account.email}`
    await logIn(page, account)

    await requestChange(page, newEmail, account.password)
    await expect(page.getByText('A verification email has been sent to your new email address')).toBeVisible()
    await expectCurrentEmail(page, account.email)

    await page.goto(await waitForEmailChangeLink(newEmail))
    await expect(page.getByText('Your email address has been updated')).toBeVisible()
    await expectCurrentEmail(page, newEmail)
    // The old address is told, in case the owner didn't ask for this
    await waitForMail(account.email, new RegExp(newEmail))

    await page.context().clearCookies()
    await page.goto('/auth/login')
    await submitLogin(page, account.email, account.password)
    await expect(page.getByText('Email or password is incorrect', { exact: true })).toBeVisible()
    await submitLogin(page, newEmail, account.password)
    await expectPath(page, '/account')
})

test('asking again replaces the earlier link', async ({ page }) => {
    const account = createAccount()
    const newEmail = `new-${account.email}`
    await logIn(page, account)
    await requestChange(page, newEmail, account.password)
    const firstLink = await waitForEmailChangeLink(newEmail)
    await requestChange(page, newEmail, account.password)
    await waitForEmailChangeLink(newEmail, [firstLink])

    await page.goto(firstLink)

    await expect(page.getByText('Invalid or expired link')).toBeVisible()
    await expectCurrentEmail(page, account.email)
})

test('a link opened while logged in to another account changes neither', async ({ page }) => {
    const account = createAccount()
    const other = createAccount()
    const newEmail = `new-${account.email}`
    await logIn(page, account)
    await requestChange(page, newEmail, account.password)
    const link = await waitForEmailChangeLink(newEmail)

    await page.context().clearCookies()
    await logIn(page, other)
    const response = await page.goto(link)

    expect(response?.status()).toBe(403)
    await expectCurrentEmail(page, other.email)
})
