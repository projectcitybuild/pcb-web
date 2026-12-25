<script setup lang="ts">
import { computed } from 'vue'
import AdminLayout from './AdminLayout.vue'
import useAdminNavigation, { type AdminNavigationEntry } from '@/admin/Navigation/useAdminNavigation'
import { sidebarMenu as manageNavigation } from '@/admin/Areas/Manage/Sidebar'
import { sidebarMenu as reviewNavigation } from '@/admin/Areas/Review/Sidebar'
import { sidebarMenu as auditingNavigation } from '@/admin/Areas/Audit/Sidebar'
import { sidebarMenu as analyzeNavigation } from '@/admin/Areas/Analyze/Sidebar'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const { currentArea } = useAdminNavigation()

const areaBadges = computed(() => {
    const pendingCount = Number(page.props.pending_appeals ?? 0)
        + Number(page.props.pending_build_rank_apps ?? 0)
        + Number(page.props.pending_player_reports ?? 0)
        + Number(page.props.pending_security_alerts ?? 0)
        + Number(page.props.pending_staff_apps ?? 0)

    return { review: pendingCount > 99 ? '99+' : pendingCount }
})

const navigation = computed<AdminNavigationEntry[]>(() => {
    if (currentArea.value === 'manage') {
        return manageNavigation
    }
    if (currentArea.value === 'review') {
        return reviewNavigation
    }
    if (currentArea.value === 'audit') {
        return auditingNavigation
    }
    if (currentArea.value === 'analyze') {
        return analyzeNavigation
    }
    return []
})
</script>

<template>
    <AdminLayout :area-badges="areaBadges" :navigation="navigation">
        <slot />
    </AdminLayout>
</template>
