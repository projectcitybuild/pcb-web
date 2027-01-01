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
    { name: 'home', heading: 'We Build Stuff.' },
    { name: 'bans', heading: 'Banned Players' },
    { name: 'vote', heading: 'Vote For' },
    { name: 'leaderboard', heading: 'Leaderboards' },
    { name: 'player-report', heading: 'Player Report' },
    { name: 'account-overview', heading: 'VisualTester' },
    { name: 'account-social', heading: 'VisualTester' },
    { name: 'account-backup-code', heading: 'VisualTester' },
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

        test('profile', async ({ page }) => {
            await openFrontPage(page, 'profile')

            // The skin is blocked, which leaves the static preview instead of a rendered 3D model
            await expect(page.getByText('Showing a static preview.')).toBeVisible()
            await expect(page).toHaveScreenshot(`profile-${viewportName}.png`, { fullPage: true })
        })

        test('navigation menu', async ({ page }) => {
            await openFrontPage(page, 'home')

            if (viewportName === 'mobile') {
                await page.getByRole('button', { name: 'Menu', exact: true }).click()
            }
            await page.getByRole('button', { name: 'Help' }).click()

            await expect(page.getByRole('link', { name: 'Ban List' })).toBeVisible()
            await expect(page).toHaveScreenshot(`navigation-menu-${viewportName}.png`)

            await page.emulateMedia({ colorScheme: 'dark' })
            await expect(page).toHaveScreenshot(`navigation-menu-dark-${viewportName}.png`)
        })

        test('user menu', async ({ page }) => {
            await openFrontPage(page, 'account-overview')
            await page.getByRole('button', { name: 'Open user menu' }).click()

            await expect(page.getByRole('link', { name: 'Sign out' })).toBeVisible()
            await expect(page).toHaveScreenshot(`user-menu-${viewportName}.png`)
        })

        test('Instagram carousel', async ({ page }) => {
            await openFrontPage(page, 'home')
            await page.getByRole('button', { name: 'View all 2 photos from this Instagram post' }).click()

            await expect(page.getByRole('dialog').getByRole('img', { name: 'A castle' })).toBeVisible()
            await expect(page).toHaveScreenshot(`instagram-carousel-${viewportName}.png`)
        })

        test('ban search without results', async ({ page }) => {
            await openFrontPage(page, 'bans')
            await page.route('**/bans?*', route => route.fulfill({
                json: { current_page: 1, data: [], from: null, last_page: 1, per_page: 50, to: null, total: 0 },
            }))
            await page.getByRole('searchbox').fill('nobody')

            await expect(page.getByRole('heading', { name: 'No results' })).toBeVisible()
            await expect(page.getByText('Searching...')).toBeHidden()
            await expect(page.locator('#ban-list')).toHaveScreenshot(`ban-search-empty-${viewportName}.png`)
        })

        test('last step of the player report', async ({ page }) => {
            await openFrontPage(page, 'player-report')
            await page.getByLabel('Your Minecraft name').fill('VisualTester')
            await page.getByLabel('Preferred contact method and details').fill('Discord: visual.tester')
            await page.getByRole('button', { name: 'Continue' }).click()
            await page.getByLabel("Player's Minecraft name").fill('GriefingPlayer')
            await page.getByRole('button', { name: 'Continue' }).click()

            await expect(page.getByText('Step 3 of 3')).toBeVisible()
            await page.evaluate(() => window.scrollTo(0, 0)) // Otherwise the navigation bar is pinned over the form
            await expect(page).toHaveScreenshot(`player-report-last-step-${viewportName}.png`, { fullPage: true })
        })
    })
}
