<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import MilestoneForm from './Partials/MilestoneForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Milestones/MilestoneEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Milestone" description="Update this milestone and what it takes to reach it.">
        <MilestoneForm :milestone="props.milestone" :types="props.types" method="put" :url="Routes.manage.milestones.update(props.milestone.id)" />
    </ManageFormPage>
</template>
