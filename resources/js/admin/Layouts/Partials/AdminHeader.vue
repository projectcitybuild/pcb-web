<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { computed, inject, ref } from 'vue'
import type { Ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import logo from '../../../../images/logo-alt.png'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import ThemeToggle from './ThemeToggle.vue'
import useAdminNavigation, { adminAreas, buildAdminBreadcrumbs } from '@/admin/Navigation/useAdminNavigation'
import type { AdminNavigationEntry } from '@/admin/Navigation/useAdminNavigation'

const props = defineProps<{
    sidebarCollapsed: boolean
    onSidebarToggle: () => void
    menuOpen: boolean
    onMenuClick: () => void
    navigation: AdminNavigationEntry[]
}>()

const page = usePage()
const { currentArea } = useAdminNavigation()

const pageTitle = inject<Ref<string>>('adminPageTitle', ref(''))

const area = computed(
    () => adminAreas.find(item => item.id === currentArea.value) ?? null
)
const breadcrumbs = computed(
    () => buildAdminBreadcrumbs(
        page.url,
        area.value,
        props.navigation,
        pageTitle.value
    )
)
</script>

<template>
    <header
        class="fixed inset-x-0 top-0 z-40 flex h-14 items-center justify-between border-b border-border bg-surface/90 px-4 backdrop-blur-md transition-[left] duration-base ease-out"
        :class="sidebarCollapsed ? 'md:left-14' : 'md:left-[18.5rem]'"
    >
        <div class="flex min-w-0 items-center gap-3">
            <button
                id="admin-menu-toggle"
                type="button"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus md:hidden"
                aria-label="Open navigation menu"
                aria-controls="admin-sidebar"
                :aria-expanded="menuOpen"
                @click="onMenuClick"
            >
                <SvgIcon :svg="Icons.menu" class="size-6" aria-hidden="true" />
            </button>

            <a :href="Routes.home" class="hidden shrink-0 items-center sm:flex md:hidden" aria-label="Project City Build website">
                <img :src="logo" alt="" class="h-6 w-auto dark:invert" />
            </a>

            <button
                type="button"
                class="hidden size-10 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus md:inline-flex"
                :aria-label="sidebarCollapsed ? 'Expand navigation' : 'Collapse navigation'"
                :title="sidebarCollapsed ? 'Expand navigation' : 'Collapse navigation'"
                aria-controls="admin-sidebar"
                :aria-expanded="!sidebarCollapsed"
                @click="onSidebarToggle"
            >
                <SvgIcon :svg="Icons.sidebarCollapse" class="size-4" aria-hidden="true" />
            </button>

            <nav v-if="breadcrumbs.length" aria-label="Breadcrumb" class="min-w-0">
                <ol class="flex min-w-0 items-center gap-2 text-sm">
                    <template v-for="(breadcrumb, index) in breadcrumbs" :key="`${breadcrumb.label}-${index}`">
                        <li
                            v-if="index > 0"
                            aria-hidden="true"
                            class="items-center text-subtle"
                            :class="index < breadcrumbs.length - 1 ? 'hidden sm:flex' : 'flex'"
                        >
                            <SvgIcon :svg="Icons.chevronRight" class="size-4" aria-hidden="true" />
                        </li>
                        <!-- Small screens keep the parent and current page; the rest is in the navigation menu. -->
                        <li class="min-w-0 truncate" :class="index < breadcrumbs.length - 2 ? 'hidden sm:list-item' : ''">
                            <Link
                                prefetch
                                v-if="breadcrumb.href"
                                :href="breadcrumb.href"
                                class="whitespace-nowrap text-muted hover:text-foreground"
                            >
                                {{ breadcrumb.label }}
                            </Link>
                            <span
                                v-else
                                :aria-current="breadcrumb.current ? 'page' : undefined"
                                :class="breadcrumb.current ? 'font-semibold text-foreground' : 'font-normal text-muted'"
                                class="truncate"
                            >
                                {{ breadcrumb.label }}
                            </span>
                        </li>
                    </template>
                </ol>
            </nav>
        </div>

        <div class="flex shrink-0 items-center">
            <ThemeToggle />
        </div>
    </header>
</template>
