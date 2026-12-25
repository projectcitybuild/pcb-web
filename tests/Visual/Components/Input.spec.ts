import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import InputGallery from './stories/InputGallery.vue'

forEachTheme((theme) => {
    test('input, select, textarea and checkbox states', async ({ mount, page }) => {
        await mount(InputGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`inputs-${theme}.png`)
    })

    test('input focus rings', async ({ mount, page }) => {
        await mount(InputGallery, { hooksConfig: componentHooks })
        const inputs = page.getByLabel('Username')

        await inputs.first().focus()
        await expect(frame(page)).toHaveScreenshot(`input-focused-${theme}.png`)

        await inputs.last().focus()
        await expect(frame(page)).toHaveScreenshot(`input-error-focused-${theme}.png`)
    })
})
