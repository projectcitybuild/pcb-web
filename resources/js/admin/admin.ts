import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import type { DefineComponent } from 'vue'
import AdminAppLayout from './Layouts/Admin/AdminAppLayout.vue'
import { adminAreas, isAdminPathWithin } from './Navigation/useAdminNavigation'

type PageModule = {
    default: DefineComponent
}

type AreaId = typeof adminAreas[number]['id']

type AreaPages = {
    pages: Record<string, () => Promise<PageModule>>
}

// Each area's page loaders live in their own chunk, so visiting one area does not download the others' loader maps.
const areaPages: Record<AreaId, () => Promise<AreaPages>> = {
    manage: () => import('./Areas/Manage/pages'),
    review: () => import('./Areas/Review/pages'),
    audit: () => import('./Areas/Audit/pages'),
}

createInertiaApp({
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
