import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import BadgeGallery from './stories/BadgeGallery.vue'

forEachTheme((theme) => {
    test('badge variants, tones and sizes', async ({ mount, page }) => {
        await mount(BadgeGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`badges-${theme}.png`)
    })
})
