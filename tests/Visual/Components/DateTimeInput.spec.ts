import { expect, forEachTheme, test } from '../support/test'
import { componentHooks } from '../support/visual'
import DateTimeInputStory from './stories/DateTimeInputStory.vue'

forEachTheme((theme) => {
    test('date and time input with its calendar open', async ({ mount, page }) => {
        await mount(DateTimeInputStory, { hooksConfig: componentHooks })

        await page.getByRole('combobox').click()

        await expect(page.getByRole('dialog')).toBeVisible()
        // The smoothing of the calendar's rotated arrow differs by a couple of pixels between runs
        await expect(page).toHaveScreenshot(`date-time-input-${theme}.png`, { maxDiffPixels: 10 })
    })
})
