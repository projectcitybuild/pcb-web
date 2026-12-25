<script setup lang="ts">
import { nextTick, onBeforeUnmount, provide, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AdminAreaRail from '@/admin/Components/AdminLayout/AdminAreaRail.vue'
import AdminHeader from '@/admin/Components/AdminLayout/AdminHeader.vue'
import AdminSidebar from '@/admin/Components/AdminLayout/AdminSidebar.vue'
import FilledButton from '@/admin/Components/Ui/FilledButton.vue'
import Toaster from '@/admin/Components/Ui/Toaster.vue'
import useTheme from '@/admin/Composables/useTheme'
import useRolePermissionPreview from '@/admin/Composables/useRolePermissionPreview'
import type { AdminNavigationEntry } from '@/admin/Navigation/useAdminNavigation'

const props = withDefaults(defineProps<{
    areaBadges?: Record<string, number | string>
    navigation?: AdminNavigationEntry[]
}>(), {
    areaBadges: () => ({}),
    navigation: () => [],
})

const page = usePage()
const { theme } = useTheme()
const { activeRoles, isPreviewing, stopPreview } = useRolePermissionPreview()
const pageTitle = ref('')
provide('adminPageTitle', pageTitle)
const sidebarOpen = ref(false)
const sidebarCollapsed = ref(false)
const sidebar = ref<InstanceType<typeof AdminSidebar> | null>(null)
let previousBodyOverflow = ''

function closeSidebar(): void {
    sidebarOpen.value = false
    nextTick(() => document.getElementById('admin-menu-toggle')?.focus())
}

function openSidebar(): void {
    sidebarOpen.value = true
    nextTick(() => sidebar.value?.focusFirst())
}

function toggleDesktopSidebar(): void {
    sidebarCollapsed.value = !sidebarCollapsed.value
}

function onKeydown(event: KeyboardEvent): void {
    if (!sidebarOpen.value) {
        return
    }

    if (event.key === 'Escape') {
        closeSidebar()
        return
    }

    if (event.key !== 'Tab') {
        return
    }

    const sidebarElement = sidebar.value?.$el
    if (!(sidebarElement instanceof HTMLElement)) {
        return
    }

    const focusableElements = sidebarElement.querySelectorAll<HTMLElement>(
        'button:not([disabled]), a[href]:not([tabindex="-1"])'
    )
    if (!focusableElements?.length) {
        return
    }

    const first = focusableElements[0]
    const last = focusableElements[focusableElements.length - 1]
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault()
        last.focus()
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault()
        first.focus()
    }
}

watch(sidebarOpen, open => {
    if (open) {
        previousBodyOverflow = document.body.style.overflow
        document.body.style.overflow = 'hidden'
        document.addEventListener('keydown', onKeydown)
    } else {
        document.body.style.overflow = previousBodyOverflow
        document.removeEventListener('keydown', onKeydown)
    }
})

onBeforeUnmount(() => {
    document.body.style.overflow = previousBodyOverflow
    document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
    <div class="min-h-screen bg-background text-foreground" :data-theme="theme">
        <a
            href="#main-content"
            class="fixed left-3 top-3 z-[60] -translate-y-16 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-lg transition-transform focus-visible:translate-y-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2"
        >
            Skip to content
        </a>

        <AdminAreaRail :area-badges="props.areaBadges" :collapsed="sidebarCollapsed" />

        <AdminHeader
            :sidebar-collapsed="sidebarCollapsed"
            :on-sidebar-toggle="toggleDesktopSidebar"
            :menu-open="sidebarOpen"
            :on-menu-click="openSidebar"
            :navigation="props.navigation"
        />

        <Transition name="app-fade">
            <button
                v-if="sidebarOpen"
                type="button"
                class="fixed inset-0 z-40 bg-black/40 backdrop-blur-[2px] md:hidden"
                aria-label="Close navigation menu"
                @click="closeSidebar"
            />
        </Transition>

        <AdminSidebar ref="sidebar" :open="sidebarOpen" :collapsed="sidebarCollapsed" :area-badges="props.areaBadges" @close="closeSidebar" />

        <main
            id="main-content"
            tabindex="-1"
            class="min-h-screen focus:outline-hidden min-w-0 px-4 pb-8 pt-20 transition-[margin] duration-base ease-out sm:px-6 md:px-8"
            :class="sidebarCollapsed ? 'md:ml-14' : 'md:ml-[18.5rem]'"
        >
            <section
                v-if="isPreviewing"
                role="status"
                aria-live="polite"
                class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-warning bg-warning-soft p-4 text-foreground"
            >
                <div class="grid gap-1">
                    <p class="font-semibold">Role preview: {{ activeRoles?.map(role => role.name).join(', ') }}</p>
                    <p class="text-sm text-muted">
                        Visual preview only. Page actions are disabled; your server permissions and visible data are unchanged.
                    </p>
                </div>
                <FilledButton variant="secondary" @click="stopPreview">
                    End preview
                </FilledButton>
            </section>

            <!-- Re-keyed per page component, so each new page plays the short entrance once. -->
            <div :key="page.component" class="app-page-enter" :inert="isPreviewing">
                <slot />
            </div>
        </main>

        <Toaster />
    </div>
</template>
