<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

interface Props {
    activations: App.Http.Data.AdminAccountActivationData[],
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
