import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import laravel from 'laravel-vite-plugin'
import { execFileSync } from 'node:child_process'
import path from 'node:path'
import { build } from 'vite'
import { fixedNow } from './clock'
import { frontDirectory, frontOrigin } from './front'

const projectDirectory = path.resolve(__dirname, '../../..')

/**
 * Builds the public site's assets and renders its pages once, before the tests. The build is separate
 * from `public/build`, so the tests never use stale assets or replace the ones the local app serves.
 */
export default async function globalSetup(): Promise<void> {
    await build({
        configFile: false,
        root: projectDirectory,
        logLevel: 'warn',
        resolve: {
            alias: { '@': path.join(projectDirectory, 'resources/js') },
        },
        plugins: [
            tailwindcss(),
            laravel({
                input: ['resources/css/front.css', 'resources/js/front/front.ts', 'resources/js/front/bans/bans.ts'],
                assets: ['resources/images/**'],
                publicDirectory: path.relative(projectDirectory, frontDirectory),
            }),
            vue(),
        ],
        build: {
            assetsInlineLimit: 0,
            chunkSizeWarningLimit: Infinity,
            reportCompressedSize: false,
        },
    })

    execFileSync('php', [
        path.resolve(__dirname, 'render-front-pages.php'),
        frontDirectory,
        frontOrigin,
        fixedNow.toISOString(),
    ], { cwd: projectDirectory, stdio: 'inherit' })
}
