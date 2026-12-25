<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WarningForm from './Partials/WarningForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Warnings/WarningEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Warning" description="Update this recorded player infraction.">
        <WarningForm :warning="props.warning" method="put" :url="`/manage/warnings/${props.warning.id}`" />
    </ManageFormPage>
</template>
