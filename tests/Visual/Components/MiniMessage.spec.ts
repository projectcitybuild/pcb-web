import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import MiniMessageGallery from './stories/MiniMessageGallery.vue'

forEachTheme((theme) => {
    test('formatted text, with and without the tags that mail does not support', async ({ mount, page }) => {
        await mount(MiniMessageGallery, { hooksConfig: componentHooks })

        await expect(page.getByText('new', { exact: true })).toHaveCount(2)
        await expect(frame(page)).toHaveScreenshot(`mini-message-${theme}.png`)
    })
})
