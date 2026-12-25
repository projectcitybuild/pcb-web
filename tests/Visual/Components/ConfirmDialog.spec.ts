import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ConfirmDialogStory from './stories/ConfirmDialogStory.vue'

forEachTheme((theme) => {
    test('dangerous confirmation', async ({ mount, page }) => {
        await mount(ConfirmDialogStory, { props: { confirmVariant: 'danger' } })

        await expect(page.getByRole('alertdialog')).toBeVisible()
        await expect(page).toHaveScreenshot(`confirm-dialog-danger-${theme}.png`)
    })

    test('neutral confirmation on a phone', async ({ mount, page }) => {
        await page.setViewportSize({ width: 390, height: 600 })
        await mount(ConfirmDialogStory, { props: { confirmVariant: 'primary' } })

        await expect(page.getByRole('alertdialog')).toBeVisible()
        await expect(page).toHaveScreenshot(`confirm-dialog-primary-mobile-${theme}.png`)
    })
})
