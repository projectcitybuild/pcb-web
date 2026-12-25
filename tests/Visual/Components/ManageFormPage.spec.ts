import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ManageFormPageStory from './stories/ManageFormPageStory.vue'

const viewports = {
    desktop: { width: 1280, height: 800 },
    mobile: { width: 390, height: 844 },
}

forEachTheme((theme) => {
    for (const [name, viewport] of Object.entries(viewports)) {
        test(`form page with a preview on ${name}`, async ({ mount, page }) => {
            await page.setViewportSize(viewport)
            await mount(ManageFormPageStory, { hooksConfig: componentHooks })

            await expect(frame(page)).toHaveScreenshot(`form-page-${name}-${theme}.png`)
        })
    }
})
