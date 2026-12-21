import type { Locator, Page } from 'playwright/test'
import type { HooksConfig } from '../playwright'

export const componentHooks: HooksConfig = { layout: 'component' }

export const pageHooks: HooksConfig = { layout: 'page' }

/**
 * The padded frame around the mounted component. Screenshot this rather than the locator
 * `mount()` returns, so shadows and focus rings outside the component's box are included.
 */
export function frame(page: Page): Locator {
    return page.locator('#root')
}
