import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import DataTableStory from './stories/DataTableStory.vue'

forEachTheme((theme) => {
    test('sorted rows with every kind of cell', async ({ mount, page }) => {
        await mount(DataTableStory, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`data-table-${theme}.png`)
    })

    test('focused row', async ({ mount, page }) => {
        await mount(DataTableStory, { hooksConfig: componentHooks })

        await page.getByRole('button', { name: 'Expires' }).focus()
        await page.keyboard.press('Tab')

        await expect(page.getByRole('row', { name: 'Founding Member' })).toBeFocused()
        await expect(frame(page)).toHaveScreenshot(`data-table-row-focused-${theme}.png`)
    })

    test('no rows', async ({ mount, page }) => {
        await mount(DataTableStory, { props: { empty: true }, hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`data-table-empty-${theme}.png`)
    })
})
