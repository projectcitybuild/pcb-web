import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import CopyIconButtonStory from './stories/CopyIconButtonStory.vue'

forEachTheme((theme) => {
    for (const outcome of ['copied', 'failed'] as const) {
        test(`${outcome} feedback`, async ({ mount, page }) => {
            await mount(CopyIconButtonStory, { hooksConfig: componentHooks })
            await page.evaluate((succeeds) => {
                navigator.clipboard.writeText = () => succeeds ? Promise.resolve() : Promise.reject(new Error('Denied'))
            }, outcome === 'copied')

            await page.getByRole('button', { name: 'Copy token', exact: true }).click()

            await expect(page.getByText(outcome === 'copied' ? 'Copied' : 'Copy failed')).toBeVisible()
            await expect(frame(page)).toHaveScreenshot(`copy-${outcome}-${theme}.png`)
        })
    }
})
