<script setup lang="ts">
import { computed } from 'vue'
import AdminLayout from './AdminLayout.vue'
import { adminMenus } from '@/admin/Navigation/adminMenus'
import useAdminNavigation, { type AdminNavigationEntry } from '@/admin/Navigation/useAdminNavigation'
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

const navigation = computed<AdminNavigationEntry[]>(() => currentArea.value ? adminMenus[currentArea.value] : [])
</script>

<template>
    <AdminLayout :area-badges="areaBadges" :navigation="navigation">
        <slot />
    </AdminLayout>
</template>
