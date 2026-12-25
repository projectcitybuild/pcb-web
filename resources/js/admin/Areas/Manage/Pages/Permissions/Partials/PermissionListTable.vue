<script setup lang="ts">
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'

interface Props {
    permissions: App.Http.Data.Admin.Manage.Permissions.AdminPermissionData[],
}
const props = defineProps<Props>()

const fields = [
    { key: 'name', label: 'Name' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.permissions" :empty-icon="Icons.permissions" />
</template>
