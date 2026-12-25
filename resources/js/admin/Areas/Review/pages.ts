import type { DefineComponent } from 'vue'

type PageModule = {
    default: DefineComponent
}

/**
 * Page loaders for this area only. Kept in its own module so that the
 * loader map is split into a per-area chunk instead of the admin entry.
 */
export const pages = import.meta.glob<PageModule>(['./Pages/**/*.vue', '!./Pages/**/Partials/**'])
