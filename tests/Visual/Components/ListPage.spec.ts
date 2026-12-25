import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ListPageStory from './stories/ListPageStory.vue'

forEachTheme((theme) => {
    test('list page with its filters open', async ({ mount, page }) => {
        await mount(ListPageStory, { hooksConfig: componentHooks })

        await page.getByRole('button', { name: 'Show filters' }).click()

        await expect(page.getByLabel('Name')).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`list-page-${theme}.png`)
    })
})
