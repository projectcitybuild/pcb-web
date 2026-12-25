import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import FeedbackGallery from './stories/FeedbackGallery.vue'
import FormGallery from './stories/FormGallery.vue'

forEachTheme((theme) => {
    test('form sections, fields, choices and actions', async ({ mount, page }) => {
        await mount(FormGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`form-${theme}.png`)
    })

    test('form notices and error summaries', async ({ mount, page }) => {
        await mount(FeedbackGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`form-feedback-${theme}.png`)
    })
})
