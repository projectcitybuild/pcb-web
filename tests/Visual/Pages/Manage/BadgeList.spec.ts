import { adminSharedProps } from '../../support/fixtures'
import InertiaPage from '../../support/InertiaPage.vue'
import { expect, forEachTheme, test } from '../../support/test'
import { pageHooks } from '../../support/visual'

test.use({ viewport: { width: 1280, height: 800 } })

const pageProps: AdminPageProps<'manage/Badges/BadgeList'> = {
    ...adminSharedProps,
    sort: null,
    direction: null,
    badges: {
        data: [
            { id: 1, display_name: 'Founding Member', unicode_icon: '★', list_hidden: false, created_at: '2025-03-01T09:00:00Z', updated_at: '2025-03-01T09:00:00Z', accounts_count: 12 },
            { id: 2, display_name: 'Event Winner', unicode_icon: '♛', list_hidden: false, created_at: '2025-08-14T18:30:00Z', updated_at: '2025-11-02T10:15:00Z', accounts_count: 4 },
            { id: 3, display_name: 'Staff Alumni', unicode_icon: '✦', list_hidden: true, created_at: '2026-01-10T12:00:00Z', updated_at: '2026-01-10T12:00:00Z', accounts_count: 0 },
        ],
        current_page: 1,
        last_page: 1,
        total: 3,
        from: 1,
        to: 3,
        links: [],
        path: '/manage/badges',
        next_page_url: null,
    },
}

forEachTheme((theme) => {
    test('badge list', async ({ mount, page }) => {
        await mount(InertiaPage, {
            props: { component: 'Badges/BadgeList', url: '/manage/badges', pageProps },
            hooksConfig: pageHooks,
        })

        await expect(page.getByRole('heading', { name: 'Badges' })).toBeVisible()
        await expect(page).toHaveScreenshot(`badge-list-${theme}.png`)
    })
})
