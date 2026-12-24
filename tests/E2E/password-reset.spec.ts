import { expect, type Page } from '@playwright/test'
import { createAccount } from './support/app'
import { expectAccountPage, expectPath, submitLogin, test } from './support/auth'
import { mailCount, waitForPasswordResetLink } from './support/mail'

/** Recovers an account through the "Forgot your password?" link and the email it sends. */

const NEW_PASSWORD = 'e2e-Nw4!kpT9#qVz2'

const REQUEST_ACCEPTED = 'If an account exists for that email address, password reset instructions have been sent.'

async function requestReset(page: Page, email: string): Promise<void> {
    await page.goto('/auth/login')
    await page.getByRole('link', { name: 'Forgot your password?' }).click()
    await page.getByPlaceholder('Enter your email address').fill(email)
    await page.getByRole('button', { name: 'Send Reset Link' }).click()
    await expect(page.getByText(REQUEST_ACCEPTED, { exact: true })).toBeVisible()
}

async function setPassword(page: Page, password: string, confirmation = password): Promise<void> {
    await page.getByPlaceholder('Enter a new password').fill(password)
    await page.getByPlaceholder('Enter the new password again').fill(confirmation)
    await page.getByRole('button', { name: 'Update Password' }).click()
}

test('a member sets a new password from the emailed link, which then stops working', async ({ page }) => {
    const account = createAccount()
    await requestReset(page, account.email)
    const link = await waitForPasswordResetLink(account.email)

    await page.goto(link)
    await setPassword(page, NEW_PASSWORD, `${NEW_PASSWORD}-typo`)
    await expectPath(page, '/auth/password-reset/edit')

    await setPassword(page, NEW_PASSWORD)
    await expectPath(page, '/auth/login')
    await expect(page.getByText('Your password has been reset. Please login', { exact: true })).toBeVisible()

    await submitLogin(page, account.email, account.password)
    await expect(page.getByText('Email or password is incorrect', { exact: true })).toBeVisible()
    await submitLogin(page, account.email, NEW_PASSWORD)
    await expectPath(page, '/account')
    await expectAccountPage(page, account.username)

    await page.context().clearCookies()
    await page.goto(link)
    await expectPath(page, '/auth/password-reset')
    await expect(page.getByText('URL is invalid or has expired. Please try again', { exact: true })).toBeVisible()
})

test('asking to reset an unknown email address looks the same and sends nothing', async ({ page }) => {
    const email = `unknown-${createAccount().email}`

    await requestReset(page, email)

    expect(await mailCount(email)).toBe(0)
})
