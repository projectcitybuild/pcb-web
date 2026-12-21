import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import { resolveAdminPage } from './Navigation/resolveAdminPage'

// A write can change any prefetched list or detail page, so drop the whole prefetch cache once it completes.
router.on('finish', (event) => {
    if (event.detail.visit.method !== 'get') {
        router.flushAll()
    }
})

createInertiaApp({
    // Brand accent, matching the active navigation indicator. The short delay keeps prefetched
    // (instant) visits from flashing the bar.
    progress: {
        color: 'var(--app-color-accent)',
        delay: 150,
        showSpinner: false,
    },
    defaults: {
        prefetch: {
            cacheFor: '30s',
            hoverDelay: 75,
        },
    },
    resolve: resolveAdminPage,
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) }).use(plugin)
        const sentryDsn = document.querySelector<HTMLMetaElement>('meta[name="sentry-dsn"]')?.content

        app.mount(el)

        // Error reporting is not needed to render the page, so keep it out of the entry chunk
        // and load it once the app is interactive.
        if (sentryDsn) {
            void import('@sentry/vue').then(Sentry => Sentry.init({ app, dsn: sentryDsn }))
        }
    },
})
