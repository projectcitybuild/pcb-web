<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import PermissionForm from './Partials/PermissionForm.vue'
</script>

<template>
    <ManageFormPage title="Create Permission" description="Define a permission that can be assigned to a role.">
        <PermissionForm method="post" url="/manage/permissions" />
    </ManageFormPage>
</template>
