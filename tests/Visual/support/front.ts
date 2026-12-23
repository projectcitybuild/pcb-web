import type { Page } from 'playwright/test'
import path from 'node:path'

/** Holds the front-end build and the rendered pages. Written by global-setup.ts before the tests run. */
export const frontDirectory = path.resolve(__dirname, '../../../storage/playwright/front')

/** Only exists inside the tests: requests to it are answered from `frontDirectory`. */
export const frontOrigin = 'http://front.test'

/** Stands in for photos, which would make every baseline megabytes large. */
const photoPlaceholder = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="9"><rect width="16" height="9" fill="#64748b"/></svg>'

/**
 * Opens a public page rendered by render-front-pages.php, with the real styles and scripts.
 *
 * Third parties stay blocked, so text uses the fallback for Google Fonts and the captcha is empty.
 *
 * @param name - A key of `$pages` in render-front-pages.php
 */
export async function openFrontPage(page: Page, name: string): Promise<void> {
    await page.route(`${frontOrigin}/build/**`, route => route.fulfill({
        path: path.join(frontDirectory, new URL(route.request().url()).pathname),
    }))
    await page.route(`${frontOrigin}/build/**/*.webp`, route => route.fulfill({
        contentType: 'image/svg+xml',
        body: photoPlaceholder,
    }))
    await page.route(`${frontOrigin}/${name}`, route => route.fulfill({
        path: path.join(frontDirectory, 'pages', `${name}.html`),
    }))

    await page.goto(`${frontOrigin}/${name}`)
}
