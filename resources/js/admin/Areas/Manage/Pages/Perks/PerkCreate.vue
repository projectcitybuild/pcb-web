<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import PerkForm from './Partials/PerkForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Perks/PerkCreate']>()
</script>

<template>
    <ManageFormPage title="Create Perk" description="Create an extra that accounts can be given in-game.">
        <PerkForm :allowed-permission-nodes="allowed_permission_nodes" :cosmetics="cosmetics" method="post" :url="Routes.manage.perks.list" />
    </ManageFormPage>
</template>
