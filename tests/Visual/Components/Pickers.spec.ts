import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import AccountPickerStory from './stories/AccountPickerStory.vue'
import PlayerPickerStory from './stories/PlayerPickerStory.vue'

forEachTheme((theme) => {
    test('selected player', async ({ mount, page }) => {
        await page.route('https://playerdb.co/**', route => route.fulfill({
            headers: { 'Access-Control-Allow-Origin': '*' },
            json: { data: { player: { id: '069a79f4-44e9-4726-a5be-fca90e38aaf5', username: 'Notch' } } },
        }))
        await page.route('https://minotar.net/**', route => route.fulfill({
            contentType: 'image/svg+xml',
            body: '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64"><rect width="64" height="64" fill="#b58d6e"/></svg>',
        }))
        await mount(PlayerPickerStory, { hooksConfig: componentHooks })

        await page.getByRole('textbox').fill('Notch')
        await page.getByRole('button', { name: 'Search' }).click()

        await expect(page.getByText('Notch', { exact: true })).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`player-selected-${theme}.png`)
    })

    test('unknown player', async ({ mount, page }) => {
        await page.route('https://playerdb.co/**', route => route.fulfill({
            status: 400,
            headers: { 'Access-Control-Allow-Origin': '*' },
            json: { message: 'No player has this name.' },
        }))
        await mount(PlayerPickerStory, { hooksConfig: componentHooks })

        await page.getByRole('textbox').fill('nobody')
        await page.getByRole('button', { name: 'Search' }).click()

        await expect(page.getByText('No player has this name.')).toBeVisible()
        await expect(frame(page)).toHaveScreenshot(`player-unknown-${theme}.png`)
    })

    test('account results and selection', async ({ mount, page }) => {
        await page.route('**/visual-test-accounts*', route => route.fulfill({
            json: [{ id: 1, username: 'Notch' }, { id: 2, username: 'NotchFan' }],
        }))
        await mount(AccountPickerStory, { hooksConfig: componentHooks })

        await page.getByRole('combobox').fill('notch')
        await expect(page.getByRole('option')).toHaveCount(2)
        await page.keyboard.press('ArrowDown')
        await expect(frame(page)).toHaveScreenshot(`account-results-${theme}.png`)

        await page.keyboard.press('Enter')
        await expect(frame(page)).toHaveScreenshot(`account-selected-${theme}.png`)
    })
})
