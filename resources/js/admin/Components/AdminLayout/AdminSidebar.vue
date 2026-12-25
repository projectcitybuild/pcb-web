<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import AdminAccountMenu from './AdminAccountMenu.vue'
import AdminNavGroup from './AdminNavGroup.vue'
import AdminNavLink from './AdminNavLink.vue'
import SvgIcon from '../SvgIcon.vue'
import { Icons } from '../SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import { filterSidebar } from '@/admin/Areas/Manage/FilterSidebar'
import { sidebarMenu as manageMenu } from '@/admin/Areas/Manage/Sidebar'
import { sidebarMenu as reviewMenu } from '@/admin/Areas/Review/Sidebar'
import { sidebarMenu as auditingMenu } from '@/admin/Areas/Audit/Sidebar'
import { sidebarMenu as analyzeMenu } from '@/admin/Areas/Analyze/Sidebar'
import useAdminNavigation, { adminAreas } from '@/admin/Navigation/useAdminNavigation'
import type { SidebarChild } from '@/admin/Navigation/Sidebar'

const props = defineProps<{
    open: boolean
    collapsed: boolean
    areaBadges: Record<string, number | string>
}>()
const emit = defineEmits<{ close: [] }>()
const { currentArea } = useAdminNavigation()
const page = usePage()
const { can } = usePermissions()

const sidebar = ref<HTMLElement | null>(null)
const visibleManageMenu = computed(() => filterSidebar(manageMenu, can))
const visibleReviewMenu = computed(() => filterSidebar(reviewMenu, can).map(section => ({
    ...section,
    children: section.children.map(item => ({
        ...item,
        badge: countFor(item),
    })),
})))

function countFor(item: SidebarChild): number {
    return item.countKey ? Number(page.props[item.countKey] ?? 0) : 0
}

const activeAreaMenu = computed(() => {
    if (currentArea.value === 'manage') {
        return visibleManageMenu.value
    }

    if (currentArea.value === 'review') {
        return visibleReviewMenu.value
    }

    if (currentArea.value === 'audit') {
        return auditingMenu
    }

    if (currentArea.value === 'analyze') {
        return analyzeMenu
    }

    return []
})

const currentAreaLabel = computed(() => adminAreas.find(area => area.id === currentArea.value)?.label ?? 'Administration')

/**
 * A single highlight slides to whichever link is current, so moving between pages shows where you went.
 * It stays still on first paint and only animates once it has been placed.
 */
const mainNavigation = ref<HTMLElement | null>(null)
const activeIndicator = ref<{ top: number, height: number } | null>(null)
const indicatorCanAnimate = ref(false)
let navigationResizeObserver: ResizeObserver | undefined

function placeActiveIndicator(): void {
    const activeLink = mainNavigation.value?.querySelector<HTMLElement>('[aria-current="page"]')

    activeIndicator.value = activeLink
        ? { top: activeLink.offsetTop, height: activeLink.offsetHeight }
        : null
}

watch([() => page.url, activeAreaMenu], () => nextTick(placeActiveIndicator))

onMounted(() => {
    placeActiveIndicator()
    requestAnimationFrame(() => {
        indicatorCanAnimate.value = true
    })

    if (mainNavigation.value) {
        navigationResizeObserver = new ResizeObserver(placeActiveIndicator)
        navigationResizeObserver.observe(mainNavigation.value)
    }
})

onBeforeUnmount(() => navigationResizeObserver?.disconnect())

function focusFirst(): void {
    sidebar.value?.querySelector<HTMLElement>('button, a[href]')?.focus()
}

function closeAfterNavigation(event: MouseEvent): void {
    if (event.target instanceof Element && event.target.closest('a[href]')) {
        emit('close')
    }
}

defineExpose({ focusFirst })
</script>

<template>
    <aside
        id="admin-sidebar"
        ref="sidebar"
        class="fixed bottom-0 left-0 top-14 z-50 flex w-[min(20rem,calc(100vw-3rem))] flex-col border-r border-border bg-surface shadow-xl transition-[translate,opacity,visibility] duration-base ease-out md:left-14 md:top-0 md:z-30 md:w-60 md:shadow-none"
        :class="[
            open ? 'visible translate-x-0' : 'invisible -translate-x-full',
            collapsed ? 'md:invisible md:-translate-x-full md:opacity-0' : 'md:visible md:translate-x-0 md:opacity-100',
        ]"
        :role="open ? 'dialog' : undefined"
        :aria-modal="open ? 'true' : undefined"
        aria-label="Administrative navigation"
        @click="closeAfterNavigation"
    >
        <div class="flex h-14 shrink-0 items-center justify-between border-b border-border pl-5 pr-3">
            <p class="truncate text-sm font-semibold text-foreground">{{ currentAreaLabel }}</p>
            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-md text-muted transition-colors hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus md:hidden"
                aria-label="Close navigation menu"
                @click.stop="$emit('close')"
            >
                <SvgIcon :svg="Icons.close" class="size-5" aria-hidden="true" />
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto px-3 pb-6 pt-3">
            <nav aria-label="Administrative areas" class="mb-3 border-b border-border pb-3 md:hidden">
                <ul class="space-y-0.5">
                    <li v-for="area in adminAreas" :key="area.id">
                        <Link
                            prefetch
                            :href="area.href"
                            :aria-current="currentArea === area.id ? 'page' : undefined"
                            :class="[
                                'flex min-h-10 items-center justify-between rounded-lg px-2 text-sm font-medium transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus',
                                currentArea === area.id ? 'bg-surface-muted text-foreground' : 'text-muted hover:bg-surface-muted hover:text-foreground',
                            ]"
                        >
                            {{ area.label }}
                            <span v-if="props.areaBadges[area.id]" class="rounded-full bg-danger-soft px-2 py-0.5 text-xs font-medium text-danger">
                                {{ props.areaBadges[area.id] }}
                            </span>
                        </Link>
                    </li>
                </ul>
            </nav>

            <nav ref="mainNavigation" aria-label="Main navigation" class="relative">
                <span
                    class="pointer-events-none absolute inset-x-0 top-0 rounded-lg bg-surface-muted"
                    :class="[
                        activeIndicator ? 'opacity-100' : 'opacity-0',
                        indicatorCanAnimate ? 'transition-[translate,height,opacity] duration-slow ease-out' : '',
                    ]"
                    :style="activeIndicator ? { translate: `0 ${activeIndicator.top}px`, height: `${activeIndicator.height}px` } : undefined"
                    aria-hidden="true"
                >
                    <span class="absolute inset-y-2 -left-3 w-1 rounded-r-full bg-accent" />
                </span>

                <ul class="relative space-y-0.5">
                    <li v-if="currentArea === 'manage'">
                        <AdminNavLink :href="Routes.manage.overview" label="Overview">
                            <template #icon>
                                <SvgIcon :svg="Icons.dashboard" class="size-4" aria-hidden="true" />
                            </template>
                        </AdminNavLink>
                    </li>
                    <AdminNavGroup
                        v-for="section in activeAreaMenu"
                        :key="section.title"
                        :title="section.title === currentAreaLabel ? undefined : section.title"
                        :children="section.children"
                    >
                        <template #child-icon="{ child }">
                            <SvgIcon :svg="Icons[child.icon]" class="size-4" />
                        </template>
                    </AdminNavGroup>
                </ul>
            </nav>
        </div>

        <div v-if="!collapsed || open" class="shrink-0 border-t border-border px-3 py-3">
            <AdminAccountMenu />
        </div>
    </aside>
</template>
