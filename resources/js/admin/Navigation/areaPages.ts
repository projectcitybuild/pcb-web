import type { DefineComponent } from 'vue'
import type { adminAreas } from './useAdminNavigation'

export type PageModule = {
    default: DefineComponent
}

export type AreaId = typeof adminAreas[number]['id']

export type AreaPages = {
    pages: Record<string, () => Promise<PageModule>>
}

/**
 * Each area's page loaders live in their own chunk, so visiting one area does not download the others' loader maps.
 */
export const areaPages: Record<AreaId, () => Promise<AreaPages>> = {
    manage: () => import('../Areas/Manage/pages'),
    review: () => import('../Areas/Review/pages'),
    audit: () => import('../Areas/Audit/pages'),
    analyze: () => import('../Areas/Analyze/pages'),
}

/**
 * Warms an area's loader chunk so a prefetched navigation does not wait on it when clicked.
 */
export function preloadAreaPages(area: AreaId): void {
    void areaPages[area]()
}
