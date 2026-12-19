import { createApp, h } from 'vue'
import { createInertiaApp, router } from '@inertiajs/vue3'
import AdminAppLayout from './Layouts/Admin/AdminAppLayout.vue'
import { areaPages } from './Navigation/areaPages'
import { adminAreas, isAdminPathWithin } from './Navigation/useAdminNavigation'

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
    resolve: async (name, page) => {
        if (!page) {
            throw new Error(`Cannot resolve administrative page "${name}" without page URL.`)
        }

        const area = adminAreas.find(area => isAdminPathWithin(page.url, area.href))?.id

        if (!area) {
            throw new Error(`Cannot determine administrative area for "${page.url}".`)
        }

        const { pages } = await areaPages[area]()
        const loadPage = pages[`./Pages/${name}.vue`]

        if (!loadPage) {
            throw new Error(`Unable to resolve administrative page "${name}" for "${area}".`)
        }

        const pageModule = await loadPage()
        const component = pageModule.default
        component.layout = component.layout || AdminAppLayout

        return component
    },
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
