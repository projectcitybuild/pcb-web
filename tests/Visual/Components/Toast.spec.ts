import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ToastGallery from './stories/ToastGallery.vue'

forEachTheme((theme) => {
    test('toast variants', async ({ mount, page }) => {
        await mount(ToastGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`toasts-${theme}.png`)
    })
})
