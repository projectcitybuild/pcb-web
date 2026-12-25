import { defineConfig } from '@playwright/experimental-ct-vue'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import path from 'node:path'

/**
 * Visual regression tests for Vue components, Inertia pages and the public Blade pages.
 *
 * Tests run in the CLI container but drive the browser in the `playwright` compose service,
 * so every screenshot is rendered by the same pinned browser, OS and fonts locally and in CI.
 * The component bundle is served on the CLI container's loopback, which `exposeNetwork`
 * tunnels through to the remote browser.
 */
const isCi = !!process.env.CI

const globalTypeFiles = [
    path.resolve(__dirname, 'resources/js/generated/generated.d.ts'),
    path.resolve(__dirname, 'resources/js/types/inertia.d.ts'),
    path.resolve(__dirname, 'resources/js/types/manage-pages.d.ts'),
    path.resolve(__dirname, 'resources/js/types/review-pages.d.ts'),
    path.resolve(__dirname, 'resources/js/types/audit-pages.d.ts'),
    path.resolve(__dirname, 'resources/js/types/analyze-pages.d.ts'),
]

export default defineConfig({
    testDir: './tests/Visual',
    testMatch: '**/*.spec.ts',
    snapshotPathTemplate: '{testDir}/__screenshots__/{testFilePath}/{arg}{ext}',
    outputDir: './storage/playwright/test-results',
    globalSetup: './tests/Visual/support/global-setup.ts',
    fullyParallel: true,
    forbidOnly: isCi,
    retries: 0,
    workers: isCi ? 2 : undefined,
    reporter: [
        [isCi ? 'github' : 'list'],
        ['html', { outputFolder: './storage/playwright/report', open: 'never' }],
    ],
    expect: {
        toHaveScreenshot: {
            animations: 'disabled',
            caret: 'hide',
            scale: 'css',
        },
    },
    use: {
        ctTemplateDir: './tests/Visual/playwright',
        ctCacheDir: './storage/playwright/ct-cache',
        ctPort: 3100,
        ctViteConfig: {
            resolve: {
                alias: { '@': path.resolve(__dirname, 'resources/js') },
            },
            plugins: [
                tailwindcss(),
                vue({ script: { globalTypeFiles } }),
            ],
        },
        connectOptions: {
            wsEndpoint: process.env.PLAYWRIGHT_WS_ENDPOINT ?? 'ws://playwright:3000/',
            exposeNetwork: '<loopback>',
        },
        viewport: { width: 800, height: 600 },
        deviceScaleFactor: 1,
        colorScheme: 'light',
        locale: 'en-GB',
        timezoneId: 'UTC',
        contextOptions: { reducedMotion: 'reduce' },
        trace: 'retain-on-failure',
    },
})
