import { expect, type Page } from '@playwright/test'
import { accountState, createAccount, totpCodeForSecret, type TestAccount } from './support/app'
import { expectPath, logIn, test } from './support/auth'

/** Turns two-factor authentication on and off from the account settings. */

async function confirmPassword(page: Page, account: TestAccount): Promise<void> {
    await expectPath(page, '/auth/confirm')
    await page.getByPlaceholder('Password').fill(account.password)
    await page.getByRole('button', { name: 'Confirm' }).click()
}

test('a member turns 2FA on, logs in with it and turns it off again', async ({ page }) => {
    const account = createAccount()
    await logIn(page, account)

    await page.goto('/account/settings/mfa')
    await page.getByRole('button', { name: 'Set up 2FA' }).click()
    await confirmPassword(page, account)
    await expectPath(page, '/account/settings/mfa')
    await page.getByRole('button', { name: 'Set up 2FA' }).click()
    await expectPath(page, '/account/settings/mfa/setup')
    const secret = (await page.getByText(/^[A-Z2-7]{16,}$/).innerText()).trim()

    // The backup code must be acknowledged before 2FA is turned on
    await page.getByLabel('Authentication code').fill(totpCodeForSecret(secret))
    await page.getByRole('button', { name: 'Turn on 2FA' }).click()
    await expectPath(page, '/account/settings/mfa/setup')
    expect(accountState(account.email)).toMatchObject({ mfa_enabled: false })

    await page.getByLabel('I\'ve saved this code somewhere safe').check()
    await page.getByLabel('Authentication code').fill(totpCodeForSecret(secret))
    await page.getByRole('button', { name: 'Turn on 2FA' }).click()
    await expect(page.getByText('2FA has successfully been enabled on your account')).toBeVisible()

    await page.context().clearCookies()
    await logIn(page, account)
    await expectPath(page, '/auth/mfa')
    await page.getByLabel('Digit 1 of 6').click()
    await page.keyboard.type(totpCodeForSecret(secret, 1))
    await page.getByRole('button', { name: 'Verify' }).click()
    await expectPath(page, '/account')

    await page.goto('/account/settings/mfa')
    await page.getByRole('link', { name: 'Disable 2FA' }).click()
    await confirmPassword(page, account)
    await page.getByRole('button', { name: 'Disable 2FA' }).click()
    await expect(page.getByText('2FA has successfully been removed from your account')).toBeVisible()

    await page.context().clearCookies()
    await logIn(page, account)
    await expectPath(page, '/account')
})
