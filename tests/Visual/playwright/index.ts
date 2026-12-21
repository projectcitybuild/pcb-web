import { beforeMount } from '@playwright/experimental-ct-vue/hooks'
import './visual.css'

export interface HooksConfig {
    /** `component` frames the mount with padding; `page` renders it edge to edge like the real app. */
    layout?: 'component' | 'page',
}

beforeMount<HooksConfig>(async ({ hooksConfig }) => {
    // Mirrors the theme bootstrap in resources/views/admin/app.blade.php, so the emulated
    // colour scheme decides the theme as it does for a visitor with no stored preference.
    document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches)
    document.getElementById('root')!.dataset.layout = hooksConfig?.layout ?? 'component'
})
