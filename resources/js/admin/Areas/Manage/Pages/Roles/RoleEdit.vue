<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import RoleForm from './Partials/RoleForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Roles/RoleEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Role" description="Update this role and the permissions assigned to its members.">
        <RoleForm :role="props.role" method="put" :url="`/manage/roles/${props.role.id}`" />
    </ManageFormPage>
</template>
