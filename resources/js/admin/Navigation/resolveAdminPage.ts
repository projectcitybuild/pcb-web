import type { Page } from '@inertiajs/core'
import type { DefineComponent } from 'vue'
import AdminAppLayout from '../Layouts/Admin/AdminAppLayout.vue'
import { areaPages } from './areaPages'
import { adminAreas, isAdminPathWithin } from './useAdminNavigation'

/**
 * Resolves an Inertia page component from the area its URL belongs to, defaulting its layout to the admin shell.
 */
export async function resolveAdminPage(name: string, page?: Page): Promise<DefineComponent> {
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
}
