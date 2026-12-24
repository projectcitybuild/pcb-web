import { expect, type Page } from '@playwright/test'
import { randomBytes } from 'node:crypto'
import { accountState, createAccount } from './support/app'
import { expectAccountPage, expectPath, submitLogin, test } from './support/auth'
import { waitForActivationLink } from './support/mail'

/** Registers through the form, then activates the account with the link emailed to it. */

interface Registration {
    email: string,
    username: string,
    password: string,
}

function newRegistration(): Registration {
    const uniqueSuffix = randomBytes(5).toString('hex')

    return {
        email: `e2e-${uniqueSuffix}@example.com`,
        username: `e2e_${uniqueSuffix}`,
        password: 'e2e-Zq7!mvR2#pLx9',
    }
}

async function submitRegistration(page: Page, registration: Registration, { acceptTerms = true } = {}): Promise<void> {
    await page.getByLabel('Email').fill(registration.email)
    await page.getByLabel('Username').fill(registration.username)
    await page.getByLabel('Password').fill(registration.password)
    if (acceptTerms) {
        await page.locator('input[name="terms"]').check()
    }
    await page.getByRole('button', { name: 'Register' }).click()
}

test('a visitor registers, activates by email and lands on the page they first asked for', async ({ page }) => {
    const registration = newRegistration()

    await page.goto('/account/donations')
    await expectPath(page, '/auth/login')
    await page.getByRole('link', { name: 'Register for free' }).click()
    await submitRegistration(page, registration)

    await expectPath(page, '/auth/activate')
    await expect(page.getByText(registration.email)).toBeVisible()
    expect(accountState(registration.email)).toMatchObject({ exists: true, activated: false })

    await page.goto(await waitForActivationLink(registration.email))

    await expectPath(page, '/account/donations')
    await expectAccountPage(page, registration.username)
    expect(accountState(registration.email)).toMatchObject({ activated: true })
})

test('resending the activation email replaces the earlier link', async ({ page }) => {
    const registration = newRegistration()
    await page.goto('/auth/register')
    await submitRegistration(page, registration)
    await expectPath(page, '/auth/activate')
    const firstLink = await waitForActivationLink(registration.email)

    await page.getByRole('button', { name: 'Resend email' }).click()
    await expect(page.getByText(`An activation email has been sent to ${registration.email}.`)).toBeVisible()
    const secondLink = await waitForActivationLink(registration.email, [firstLink])

    const staleResponse = await page.goto(firstLink)
    expect(staleResponse?.status()).toBe(404)
    expect(accountState(registration.email)).toMatchObject({ activated: false })

    await page.goto(secondLink)
    await expectPath(page, '/account')
    expect(accountState(registration.email)).toMatchObject({ activated: true })
})

test('an email address and username that are taken are refused', async ({ page }) => {
    const existing = createAccount()
    await page.goto('/auth/register')

    await submitRegistration(page, { ...newRegistration(), email: existing.email, username: existing.username })

    await expectPath(page, '/auth/register')
    await expect(page.getByText('The email has already been taken.')).toBeVisible()
    await expect(page.getByText('The username has already been taken.')).toBeVisible()
})

test('registration needs the terms to be accepted', async ({ page }) => {
    const registration = newRegistration()
    await page.goto('/auth/register')

    await submitRegistration(page, registration, { acceptTerms: false })

    await expectPath(page, '/auth/register')
    await expect(page.getByText('The terms must be accepted.')).toBeVisible()
    await expect(page.getByLabel('Email')).toHaveValue(registration.email)
    expect(accountState(registration.email)).toMatchObject({ exists: false })
})

test('an unactivated account that logs in is sent to verify its email', async ({ page }) => {
    const account = createAccount('unactivated')
    await page.goto('/auth/login')

    await submitLogin(page, account.email, account.password)

    await expectPath(page, '/auth/activate')
    await expect(page.getByText(account.email)).toBeVisible()
    await page.goto('/account')
    await expectPath(page, '/auth/activate')
})
