import { expect, forEachTheme, test } from '../support/test'
import { componentHooks, frame } from '../support/visual'
import ReviewDiscussionStory from './stories/ReviewDiscussionStory.vue'

forEachTheme((theme) => {
    for (const state of ['messages', 'failed', 'missing'] as const) {
        test(`discussion: ${state}`, async ({ mount, page }) => {
            await mount(ReviewDiscussionStory, { props: { state }, hooksConfig: componentHooks })

            await expect(frame(page)).toHaveScreenshot(`discussion-${state}-${theme}.png`)
        })
    }
})
