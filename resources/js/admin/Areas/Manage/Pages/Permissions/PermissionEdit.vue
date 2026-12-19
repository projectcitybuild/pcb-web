<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import PermissionForm from './Partials/PermissionForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Permissions/PermissionEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Permission" description="Update this permission and the resource access it represents.">
        <PermissionForm :permission="props.permission" method="put" :url="`/manage/permissions/${props.permission.id}`" />
    </ManageFormPage>
</template>
