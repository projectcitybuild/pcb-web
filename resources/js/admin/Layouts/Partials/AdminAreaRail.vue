<script setup lang="ts">
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons, type IconComponent } from '@/admin/Components/Ui/SvgIcon.vue'
import { Link } from '@inertiajs/vue3'
import { Routes } from '@/admin/Navigation/Routes'
import { preloadAreaPages, type AreaId } from '@/admin/Navigation/areaPages'
import AdminAccountMenu from './AdminAccountMenu.vue'
import useAdminNavigation, { adminAreas } from '@/admin/Navigation/useAdminNavigation'

const props = defineProps<{
    areaBadges: Record<string, number | string>
    collapsed: boolean
}>()

const { currentArea } = useAdminNavigation()

const areaIcons: Record<AreaId, IconComponent> = {
    manage: Icons.dashboard,
    review: Icons.gavel,
    audit: Icons.eyeSearch,
    analyze: Icons.chart,
}
</script>

<template>
    <aside class="fixed inset-y-0 left-0 z-40 hidden w-14 flex-col items-center border-r border-border bg-surface-muted md:flex" aria-label="Area navigation">
        <div class="flex h-14 w-full items-center justify-center border-b border-border">
            <a
                :href="Routes.home"
                class="flex size-9 items-center justify-center rounded-lg bg-accent text-accent-foreground shadow-xs transition-[background-color,transform] hover:bg-accent-hover active:scale-95 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-surface-muted"
                aria-label="Project City Build website"
                title="Project City Build website"
            >
                <SvgIcon :svg="Icons.cube" class="size-5" aria-hidden="true" />
            </a>
        </div>

        <nav class="flex w-full flex-col items-center gap-2.5 py-5" aria-label="Administrative areas">
            <!-- Analyze runs heavy queries, so it is not prefetched by merely opening another page. -->
            <Link
                v-for="area in adminAreas"
                :key="area.id"
                :prefetch="area.id === 'analyze' ? 'hover' : ['mount', 'hover']"
                :href="area.href"
                :aria-label="area.label"
                :aria-current="currentArea === area.id ? 'page' : undefined"
                @mouseenter="preloadAreaPages(area.id)"
                @focus="preloadAreaPages(area.id)"
                :class="[
                    'group relative flex size-10 items-center justify-center rounded-lg transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-surface-muted',
                    currentArea === area.id ? 'bg-surface text-foreground shadow-xs' : 'text-muted hover:bg-surface-hover hover:text-foreground',
                ]"
            >
                <span
                    class="absolute -left-2 top-1/2 h-5 w-1 -translate-y-1/2 rounded-r-full bg-accent transition-[opacity,scale] duration-base"
                    :class="currentArea === area.id ? 'scale-y-100 opacity-100' : 'scale-y-0 opacity-0'"
                    aria-hidden="true"
                />
                <SvgIcon
                    :svg="areaIcons[area.id]"
                    class="size-5"
                    aria-hidden="true"
                />

                <span
                    v-if="props.areaBadges[area.id]"
                    class="absolute -right-1 -top-1 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[9px] font-semibold leading-none text-danger-foreground ring-2 ring-surface-muted"
                    :aria-label="`${props.areaBadges[area.id]} pending review items`"
                >
                    {{ props.areaBadges[area.id] }}
                </span>

                <span class="pointer-events-none invisible absolute left-full top-1/2 z-50 ml-3 -translate-x-1 -translate-y-1/2 whitespace-nowrap rounded-md bg-foreground px-2.5 py-1.5 text-xs font-medium text-background opacity-0 shadow-md transition-[opacity,translate,visibility] group-hover:visible group-hover:translate-x-0 group-hover:opacity-100 group-hover:delay-150 group-focus-visible:visible group-focus-visible:translate-x-0 group-focus-visible:opacity-100">
                    {{ area.label }}
                </span>
            </Link>
        </nav>

        <div v-if="props.collapsed" class="mt-auto w-full border-t border-border py-3">
            <AdminAccountMenu collapsed />
        </div>
    </aside>
</template>
