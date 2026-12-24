import { expect, type Page } from '@playwright/test'
import { accountState, createAccount, totpCode, type TestAccount } from './support/app'
import { expectAccountPage, expectPath, submitLogin, test } from './support/auth'

/** Logs in and out through the forms, including the two-factor step. */

async function logIn(page: Page, account: TestAccount): Promise<void> {
    await page.goto('/auth/login')
    await submitLogin(page, account.email, account.password)
}

async function enterTotpCode(page: Page, code: string): Promise<void> {
    await page.getByLabel('Digit 1 of 6').click()
    await page.keyboard.type(code)
    await page.getByRole('button', { name: 'Verify' }).click()
}

async function expectLoggedOut(page: Page): Promise<void> {
    await page.goto('/account')
    await expectPath(page, '/auth/login')
}

test('a member logs in and signs out again', async ({ page }) => {
    const account = createAccount()

    await logIn(page, account)

    await expectPath(page, '/account')
    await expectAccountPage(page, account.username)

    await page.locator('#user-menu-button').click()
    await page.getByRole('link', { name: 'Sign out' }).click()

    await expectPath(page, '/auth/login')
    await expectLoggedOut(page)
})

test('a wrong password and an unknown email are refused alike', async ({ page }) => {
    const account = createAccount()
    await page.goto('/auth/login')

    for (const [email, password] of [[account.email, 'not-the-password'], [`unknown-${account.email}`, account.password]]) {
        await submitLogin(page, email, password)

        await expect(page.getByText('Email or password is incorrect', { exact: true })).toBeVisible()
        await expect(page.getByLabel('Email')).toHaveValue(email)
    }
    await expectLoggedOut(page)
})

test('a visitor returns to the page they asked for after logging in', async ({ page }) => {
    const account = createAccount()
    await page.goto('/account/donations')
    await expectPath(page, '/auth/login')

    await submitLogin(page, account.email, account.password)

    await expectPath(page, '/account/donations')
})

for (const { stay, outcome } of [{ stay: true, outcome: 'stays' }, { stay: false, outcome: 'does not stay' }]) {
    test(`a member ${outcome} logged in after the session ends, as they chose`, async ({ page, context }) => {
        const account = createAccount()
        await page.goto('/auth/login')
        await page.getByRole('checkbox').setChecked(stay)
        await submitLogin(page, account.email, account.password)
        await expectPath(page, '/account')

        // Everything but the "remember me" cookie goes, as when the session runs out
        await context.clearCookies({ name: /^(?!remember_)/ })
        await page.goto('/account')

        await expectPath(page, stay ? '/account' : '/auth/login')
    })
}

test('an account with two-factor authentication needs a valid code', async ({ page }) => {
    const account = createAccount('mfa')

    await logIn(page, account)
    await expectPath(page, '/auth/mfa')

    await page.goto('/account')
    await expectPath(page, '/auth/mfa')

    const validCode = totpCode(account)
    // Differs from the valid code in every digit
    await enterTotpCode(page, validCode.replace(/\d/g, digit => String((Number(digit) + 1) % 10)))
    await expect(page.getByText("This 2FA code isn't valid. Please try again.", { exact: true })).toBeVisible()

    await enterTotpCode(page, totpCode(account))

    await expectPath(page, '/account')
    await expectAccountPage(page, account.username)
})

test('a backup code removes two-factor authentication from an account', async ({ page }) => {
    const account = createAccount('mfa')
    await logIn(page, account)
    await page.getByRole('link', { name: 'Unable to verify?' }).click()

    await page.getByPlaceholder('Enter your backup code').fill('not-the-backup-code')
    await page.getByRole('button', { name: 'Recover' }).click()
    await expect(page.getByText('Your backup code is incorrect, please try again', { exact: true })).toBeVisible()
    expect(accountState(account.email)).toMatchObject({ mfa_enabled: true })

    await page.getByPlaceholder('Enter your backup code').fill(account.backup_code!)
    await page.getByRole('button', { name: 'Recover' }).click()

    await expectPath(page, '/auth/login')
    await expect(page.getByText('MFA removed. Please login again', { exact: true })).toBeVisible()
    expect(accountState(account.email)).toMatchObject({ mfa_enabled: false })

    await submitLogin(page, account.email, account.password)
    await expectPath(page, '/account')
})
