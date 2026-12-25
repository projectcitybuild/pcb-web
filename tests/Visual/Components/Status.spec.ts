import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import StatusGallery from './stories/StatusGallery.vue'

forEachTheme((theme) => {
    test('status filters, timeline and empty state', async ({ mount, page }) => {
        await mount(StatusGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`status-${theme}.png`)
    })
})
