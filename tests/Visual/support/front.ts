import type { Page } from 'playwright/test'
import path from 'node:path'

/** Holds the front-end build and the rendered pages. Written by global-setup.ts before the tests run. */
export const frontDirectory = path.resolve(__dirname, '../../../storage/playwright/front')

/** Only exists inside the tests: requests to it are answered from `frontDirectory`. */
export const frontOrigin = 'http://front.test'

/** Stands in for photos, which would make every baseline megabytes large. */
const photoPlaceholder = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="9"><rect width="16" height="9" fill="#64748b"/></svg>'

/** As large as a real post, because the carousel shows photos at their own size. */
const instagramPlaceholder = '<svg xmlns="http://www.w3.org/2000/svg" width="1080" height="1080"><rect width="1080" height="1080" fill="#64748b"/></svg>'

/** As large as the biggest face requested, because the profile page shows it at its own size. */
const facePlaceholder = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><rect width="100" height="100" fill="#b58b6b"/></svg>'

/**
 * Opens a public page rendered by render-front-pages.php, with the real styles and scripts.
 *
 * Third parties stay blocked, so text uses the fallback for Google Fonts and the captcha is empty. Player
 * faces and bodies are the exception: a plain square stands in for them.
 *
 * @param name - A key of `$pages` in render-front-pages.php
 */
export async function openFrontPage(page: Page, name: string): Promise<void> {
    await page.route(`${frontOrigin}/build/**`, route => route.fulfill({
        path: path.join(frontDirectory, new URL(route.request().url()).pathname),
    }))
    await page.route(/\/build\/.*\.(webp|jpe?g)$/, route => route.fulfill({
        contentType: 'image/svg+xml',
        body: photoPlaceholder,
    }))
    await page.route(`${frontOrigin}/instagram-images/*`, route => route.fulfill({
        contentType: 'image/svg+xml',
        body: instagramPlaceholder,
    }))
    await page.route(/^https:\/\/minotar\.net\/(helm|body)\//, route => route.fulfill({
        contentType: 'image/svg+xml',
        body: facePlaceholder,
    }))
    await page.route(`${frontOrigin}/${name}`, route => route.fulfill({
        path: path.join(frontDirectory, 'pages', `${name}.html`),
    }))

    await page.goto(`${frontOrigin}/${name}`)

    // Images below the fold load lazily, so a full-page screenshot could be taken before they arrive
    await page.evaluate(() => Promise.all(Array.from(document.images, (image) => {
        image.loading = 'eager'

        return image.decode().catch(() => {}) // Blocked images stay broken
    })))
}
