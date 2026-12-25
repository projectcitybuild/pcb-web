<script setup lang="ts">
import AdminNavLink from './AdminNavLink.vue'
import type { SidebarChild } from '@/admin/Navigation/Sidebar'

defineProps<{
    /** Omitted when it would repeat the area name shown above the navigation. */
    title?: string
    children: SidebarChild[]
}>()
</script>

<template>
    <li>
        <p v-if="title" class="mb-1 mt-5 truncate px-2 text-xs font-medium text-subtle">{{ title }}</p>
        <ul class="space-y-0.5">
            <li v-for="child in children" :key="child.route">
                <AdminNavLink :href="child.route" :label="child.title" :badge="child.badge">
                    <template #icon>
                        <slot name="child-icon" :child="child" />
                    </template>
                </AdminNavLink>
            </li>
        </ul>
    </li>
</template>
