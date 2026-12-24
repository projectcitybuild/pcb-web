import { test as base, expect, type Page } from '@playwright/test'
import { clearThrottles, type TestAccount } from './app'

/** Where the Vite dev server says it is, in public/hot. The browser's container can't reach it there. */
const VITE_DEV_SERVER = 'http://localhost:5173'

/** Cloudflare's test secret key accepts this in place of a solved challenge. */
const DUMMY_CAPTCHA_TOKEN = 'XXXX.DUMMY.TOKEN.XXXX'

/** Stands in for the Turnstile widget, adding the form field a solved challenge would. */
const SOLVED_CAPTCHA_SCRIPT = `
    const solve = () => {
        for (const widget of document.querySelectorAll('.cf-turnstile')) {
            const input = document.createElement('input')
            input.type = 'hidden'
            input.name = widget.dataset.responseFieldName
            input.value = '${DUMMY_CAPTCHA_TOKEN}'
            widget.append(input)
        }
    }
    // The script tag is async, so it can run before the form has been parsed
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', solve) : solve()
`

export const test = base.extend<{ allowedHosts: string[], localApp: void }>({
    /** Hosts besides the local app that a test means to visit. */
    allowedHosts: [[], { option: true }],

    localApp: [async ({ page, baseURL, allowedHosts }, use) => {
        clearThrottles()

        // With `npm run dev` running, pages load their scripts from the dev server. This process runs beside it,
        // so it fetches them for the browser. Built assets come from the app itself and aren't affected.
        await page.route(`${VITE_DEV_SERVER}/**`, async route => {
            // Vite serves a stylesheet as CSS or as a script depending on what the request accepts
            const accept = await route.request().headerValue('accept') ?? '*/*'
            const response = await fetch(route.request().url(), { headers: { accept } })
            await route.fulfill({
                status: response.status,
                contentType: response.headers.get('content-type') ?? undefined,
                headers: { 'access-control-allow-origin': '*' },
                body: Buffer.from(await response.arrayBuffer()),
            })
        })

        // The local site key makes Turnstile ask for a click inside its closed frame. The app still verifies the
        // token with Cloudflare, which needs the test secret key from .env.example.
        await page.route('https://challenges.cloudflare.com/turnstile/**', route => route.fulfill({
            contentType: 'text/javascript',
            body: SOLVED_CAPTCHA_SCRIPT,
        }))

        // Some legacy paths (e.g. /login) redirect to the production site, which must never be typed into.
        let strayUrl: string | null = null
        page.on('framenavigated', frame => {
            const url = new URL(frame.url())
            if (frame === page.mainFrame() && url.protocol.startsWith('http') && ![new URL(baseURL!).host, ...allowedHosts].includes(url.host)) {
                strayUrl = frame.url()
                void page.close()
            }
        })

        await use()

        expect(strayUrl, 'The test navigated away from the local app').toBeNull()
    }, { auto: true }],
})

export async function expectPath(page: Page, path: string): Promise<void> {
    await expect(page).toHaveURL(url => url.pathname === path)
}

/** Fills in and submits the login form on the current page. */
export async function submitLogin(page: Page, email: string, password: string): Promise<void> {
    await page.getByLabel('Email').fill(email)
    await page.getByLabel('Password').fill(password)
    await page.getByRole('button', { name: 'Sign In' }).click()
}

/** Logs in through the login page. */
export async function logIn(page: Page, account: TestAccount): Promise<void> {
    await page.goto('/auth/login')
    await submitLogin(page, account.email, account.password)
    await expect(page).toHaveURL(url => url.pathname !== '/auth/login')
}

/** The account pages are headed by the logged-in username. */
export async function expectAccountPage(page: Page, username: string): Promise<void> {
    await expect(page.getByRole('heading', { level: 1, name: username })).toBeVisible()
}
