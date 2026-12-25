import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import TabsStory from './stories/TabsStory.vue'

forEachTheme((theme) => {
    test('indicator follows the selected tab', async ({ mount, page }) => {
        await mount(TabsStory, { hooksConfig: componentHooks })

        await page.getByRole('tab', { name: 'Linked players' }).click()

        await expect(page.getByRole('tabpanel')).toHaveCount(1)
        await expect(page.getByRole('tabpanel')).toHaveText('Linked players panel')
        await expect(frame(page)).toHaveScreenshot(`tabs-${theme}.png`)
    })
})
