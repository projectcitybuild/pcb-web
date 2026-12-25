<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import MilestoneForm from './Partials/MilestoneForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Milestones/MilestoneCreate']>()
</script>

<template>
    <ManageFormPage title="Create Milestone" description="Accounts that already qualify will get the milestone within an hour.">
        <MilestoneForm :types="props.types" method="post" :url="Routes.manage.milestones.list" />
    </ManageFormPage>
</template>
