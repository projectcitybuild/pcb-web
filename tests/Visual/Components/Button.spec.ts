import Button from '../../../resources/js/admin/Components/Ui/Button.vue'
import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ButtonGallery from './stories/ButtonGallery.vue'

forEachTheme((theme) => {
    test('button variants, sizes and states', async ({ mount, page }) => {
        await mount(ButtonGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`buttons-${theme}.png`)
    })

    test('button keyboard focus ring', async ({ mount, page }) => {
        await mount(Button, {
            props: { variant: 'primary' },
            slots: { default: 'Save changes' },
            hooksConfig: componentHooks,
        })

        await page.keyboard.press('Tab')

        await expect(frame(page)).toHaveScreenshot(`button-focused-${theme}.png`)
    })
})
