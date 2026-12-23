<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import { Routes } from '../../../../Navigation/Routes'
import PerkForm from './Partials/PerkForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Perks/PerkCreate']>()
</script>

<template>
    <ManageFormPage title="Create Perk" description="Create an extra that accounts can be given in-game.">
        <PerkForm :allowed-permission-nodes="allowed_permission_nodes" method="post" :url="Routes.manage.perks.list" />
    </ManageFormPage>
</template>
