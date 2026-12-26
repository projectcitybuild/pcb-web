import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ChartGallery from './stories/ChartGallery.vue'
import FunnelChartStory from './stories/FunnelChartStory.vue'
import HeatmapTableStory from './stories/HeatmapTableStory.vue'
import StackedColumnGraphStory from './stories/StackedColumnGraphStory.vue'

forEachTheme((theme) => {
    test('stat tiles, bar list and proportion bar', async ({ mount, page }) => {
        await mount(ChartGallery, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`charts-${theme}.png`)
    })

    test('column graph with a tooltip and its table', async ({ mount, page }) => {
        await mount(StackedColumnGraphStory, { hooksConfig: componentHooks })

        await page.getByRole('button', { name: 'Show as table' }).click()
        await page.getByRole('group', { name: 'Job runs' }).focus()
        await page.keyboard.press('Home')
        await page.keyboard.press('ArrowRight')

        await expect(frame(page)).toHaveScreenshot(`column-graph-${theme}.png`)
    })

    test('column graph without data', async ({ mount, page }) => {
        await mount(StackedColumnGraphStory, { props: { empty: true }, hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`column-graph-empty-${theme}.png`)
    })

    test('funnel with an unchanged, a tiny and an empty step', async ({ mount, page }) => {
        await mount(FunnelChartStory, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`funnel-${theme}.png`)
    })

    test('heatmap with labels, and compact', async ({ mount, page }) => {
        await mount(HeatmapTableStory, { hooksConfig: componentHooks })

        await expect(frame(page)).toHaveScreenshot(`heatmap-${theme}.png`)
    })
})
