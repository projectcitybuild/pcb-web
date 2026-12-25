<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    activations: App.Http.Data.Admin.Manage.Accounts.AdminAccountActivationData[],
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'created_at', label: 'Created At' },
    { key: 'expires_at', label: 'Expires At' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="activations" empty-message="No pending activations" :empty-icon="Icons.permissions">
        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
        </template>
        <template #expires_at="{ item }">
            <RelativeTime :value="item.expires_at" />
        </template>
    </DataTable>
</template>
