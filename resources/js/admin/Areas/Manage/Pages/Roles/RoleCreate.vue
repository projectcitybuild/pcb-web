<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import RoleForm from './Partials/RoleForm.vue'
</script>

<template>
    <ManageFormPage title="Create Role" description="Create a role to group members and grant application permissions.">
        <RoleForm method="post" url="/manage/roles" />
    </ManageFormPage>
</template>
