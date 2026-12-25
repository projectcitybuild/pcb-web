import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import InfinitePaginationStory from './stories/InfinitePaginationStory.vue'

const listUrl = '**/visual-test-list*'

forEachTheme((theme) => {
    for (const skeleton of ['table', 'cards'] as const) {
        test(`${skeleton} placeholder while the first page loads`, async ({ mount, page }) => {
            await page.route(listUrl, () => {}) // Never answers
            await mount(InfinitePaginationStory, { props: { skeleton }, hooksConfig: componentHooks })

            await expect(page.getByRole('status', { name: 'Loading results' })).toBeVisible()
            await expect(frame(page)).toHaveScreenshot(`skeleton-${skeleton}-${theme}.png`)
        })
    }

    test('loading the next page', async ({ mount, page }) => {
        await page.route(listUrl, () => {}) // Never answers
        await mount(InfinitePaginationStory, { props: { withFirstPage: true }, hooksConfig: componentHooks })

        await expect(page.getByText('Loading more')).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`loading-more-${theme}.png`)
    })

    test('next page fails', async ({ mount, page }) => {
        await page.route(listUrl, route => route.fulfill({ status: 500 }))
        await mount(InfinitePaginationStory, { props: { withFirstPage: true }, hooksConfig: componentHooks })

        await expect(page.getByRole('alert')).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`next-page-failed-${theme}.png`)
    })

    test('end of results', async ({ mount, page }) => {
        await page.route(listUrl, route => route.fulfill({
            json: { data: [{ id: 3, name: 'Staff Alumni' }], path: '/visual-test-list', next_page_url: null, current_page: 2, total: 3 },
        }))
        await mount(InfinitePaginationStory, { props: { withFirstPage: true }, hooksConfig: componentHooks })

        await expect(page.getByText('End of results')).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`end-of-results-${theme}.png`)
    })
})
