<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'

interface Props {
    roles: App.Http.Data.Admin.Manage.Accounts.AdminAccountRoleData[],
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
    { key: 'role_type', label: 'Role Type' },
]
</script>

<template>
    <DataTable
        :fields="fields"
        :rows="roles"
        empty-message="No roles assigned"
        :empty-icon="Icons.roles"
    />
</template>
