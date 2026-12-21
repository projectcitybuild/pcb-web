import { defineConfig } from '@playwright/test'

/**
 * End-to-end tests against the running local app and real third-party test environments (e.g. Stripe test mode).
 *
 * Tests run in the CLI container and drive the browser in the `playwright` compose service, which
 * reaches the app at http://nginx on the compose network. Stripe webhooks only reach the app while the
 * `stripe-cli` compose service is forwarding them, so start both with `just test-e2e`.
 *
 * These tests write to the app's own database (not `testing`) and create Stripe test customers.
 */
const isCi = !!process.env.CI

export default defineConfig({
    testDir: './tests/E2E',
    testMatch: '**/*.spec.ts',
    outputDir: './storage/playwright/e2e-results',
    globalSetup: './tests/E2E/support/global-setup.ts',
    fullyParallel: true,
    forbidOnly: isCi,
    retries: 0,
    workers: 2,
    // A test waits on Stripe's hosted checkout and then on the webhook being queued and processed.
    timeout: 180_000,
    expect: { timeout: 15_000 },
    reporter: [
        [isCi ? 'github' : 'list'],
        ['html', { outputFolder: './storage/playwright/e2e-report', open: 'never' }],
    ],
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'http://nginx',
        connectOptions: {
            wsEndpoint: process.env.PLAYWRIGHT_WS_ENDPOINT ?? 'ws://playwright:3000/',
        },
        viewport: { width: 1280, height: 900 },
        locale: 'en-US',
        timezoneId: 'UTC',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
})
