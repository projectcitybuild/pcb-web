<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    ips: App.Http.Data.Admin.Manage.Players.MinecraftPlayerIpData[],
}
defineProps<Props>()

const fields = [
    { key: 'ip', label: 'IP Address' },
    { key: 'times_connected', label: 'Times Connected' },
    { key: 'updated_at', label: 'Last Used' },
    { key: 'created_at', label: 'First Used' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="ips" :empty-icon="Icons.servers">
        <template #updated_at="{ item }">
            <RelativeTime :value="item.updated_at" />
        </template>
        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
        </template>
    </DataTable>
</template>
