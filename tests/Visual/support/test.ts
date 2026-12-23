import { test as base, expect } from '@playwright/experimental-ct-vue'
import { fixedNow } from './clock'

export type Theme = 'light' | 'dark'

/**
 * Component test fixture for visual tests. Freezes the clock and stops the browser reaching
 * anything but the component server, so screenshots never depend on the date or the network.
 */
export const test = base.extend<{ deterministicPage: void }>({
    deterministicPage: [async ({ page }, use) => {
        await page.clock.setFixedTime(fixedNow)
        await page.route(
            url => !['localhost', '127.0.0.1'].includes(url.hostname),
            route => route.abort('blockedbyclient'),
        )

        await use()
    }, { auto: true }],
})

/**
 * Defines the given tests once per colour scheme. The admin follows the browser's scheme,
 * so this snapshots both themes the way visitors see them.
 */
export function forEachTheme(defineTests: (theme: Theme) => void): void {
    for (const theme of ['light', 'dark'] as const) {
        test.describe(theme, () => {
            test.use({ colorScheme: theme })
            defineTests(theme)
        })
    }
}

export { expect }
