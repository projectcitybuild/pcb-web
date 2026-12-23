import { openFrontPage } from '../../support/front'
import { expect, test } from '../../support/test'

const viewports = {
    desktop: { width: 1280, height: 800 },
    mobile: { width: 390, height: 844 },
}

/** Pages rendered by render-front-pages.php, with the heading that shows the right one was opened. */
const pages = [
    { name: 'login', heading: 'Sign In' },
    { name: 'login-errors', heading: 'Sign In' },
    { name: 'register', heading: 'Create an Account' },
    { name: 'register-errors', heading: 'Create an Account' },
    { name: 'verify-email', heading: 'Verify Your Email' },
    { name: 'password-reset-request', heading: 'Forgot Your Password?' },
    { name: 'password-reset-new-password', heading: 'Password Reset' },
    { name: 'mfa-challenge', heading: 'Two Factor Authentication' },
    { name: 'mfa-recovery', heading: "Can't verify?" },
    { name: 'confirm-password', heading: 'Reauthenticate' },
    { name: 'donate', heading: 'Help Keep Us Online' },
    { name: 'not-found', heading: 'Page not found.' },
]

for (const [viewportName, viewport] of Object.entries(viewports)) {
    test.describe(viewportName, () => {
        test.use({ viewport })

        for (const { name, heading } of pages) {
            test(name, async ({ page }) => {
                await openFrontPage(page, name)

                await expect(page.getByRole('heading', { level: 1, name: heading })).toBeVisible()
                await expect(page).toHaveScreenshot(`${name}-${viewportName}.png`, { fullPage: true })
            })
        }

        test('donation dialog', async ({ page }) => {
            await openFrontPage(page, 'donate')
            await page.getByRole('button', { name: 'Choose Iron Tier' }).click()

            await expect(page.getByRole('dialog')).toBeVisible()
            await expect(page).toHaveScreenshot(`donation-dialog-${viewportName}.png`)
        })
    })
}
