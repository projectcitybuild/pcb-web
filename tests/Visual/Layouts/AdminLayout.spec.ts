import { adminSharedProps } from '../support/fixtures'
import InertiaPage from '../support/InertiaPage.vue'
import { expect, forEachTheme, test } from '../support/test'
import { pageHooks } from '../support/visual'

const pageProps: AdminPageProps<'review/Home'> = {
    ...adminSharedProps,
    pending_appeals: 3,
    pending_build_rank_apps: 12,
    pending_player_reports: 100,
    oldestPending: {
        pending_appeals: '2026-01-02T12:00:00Z',
        pending_build_rank_apps: '2026-01-14T12:00:00Z',
        pending_player_reports: '2026-01-13T12:00:00Z',
        pending_security_alerts: null,
        pending_staff_apps: null,
    },
}

const reviewHome = {
    props: { component: 'Home', url: '/review', pageProps },
    hooksConfig: pageHooks,
}

forEachTheme((theme) => {
    test.describe('desktop', () => {
        test.use({ viewport: { width: 1280, height: 800 } })

        test('pending counts and the account menu', async ({ mount, page }) => {
            await mount(InertiaPage, reviewHome)
            await page.getByRole('button', { name: 'Open account menu for Visual Test Admin' }).click()

            await expect(page.getByRole('menu', { name: 'Account menu' })).toBeVisible()
            await expect(page).toHaveScreenshot(`desktop-${theme}.png`)
        })

        test('collapsed sidebar', async ({ mount, page }) => {
            await mount(InertiaPage, reviewHome)
            await page.getByRole('button', { name: 'Collapse navigation' }).click()
            await page.getByRole('button', { name: 'Open account menu for Visual Test Admin' }).click()

            await expect(page.getByRole('menu', { name: 'Account menu' })).toBeVisible()
            await expect(page).toHaveScreenshot(`desktop-collapsed-${theme}.png`)
        })
    })

    test.describe('mobile', () => {
        test.use({ viewport: { width: 390, height: 844 } })

        test('navigation menu', async ({ mount, page }) => {
            await mount(InertiaPage, reviewHome)
            await page.getByRole('button', { name: 'Open navigation menu' }).click()

            await expect(page.getByRole('dialog', { name: 'Administrative navigation' })).toBeVisible()
            await expect(page).toHaveScreenshot(`mobile-menu-${theme}.png`)
        })
    })
})
