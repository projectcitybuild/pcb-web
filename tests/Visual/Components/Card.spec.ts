import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import CardGallery from './stories/CardGallery.vue'

forEachTheme((theme) => {
    test('card variants and slots', async ({ mount, page }) => {
        await mount(CardGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`cards-${theme}.png`)
    })
})
