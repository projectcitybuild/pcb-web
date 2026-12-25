<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import PerkForm from './Partials/PerkForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Perks/PerkEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Perk" description="Changes also apply to accounts that already have this perk.">
        <PerkForm
            :perk="perk"
            :allowed-permission-nodes="allowed_permission_nodes"
            :cosmetics="cosmetics"
            method="put"
            :url="Routes.manage.perks.update(perk.id)"
        />
    </ManageFormPage>
</template>
