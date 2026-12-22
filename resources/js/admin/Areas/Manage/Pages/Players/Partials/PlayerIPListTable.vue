<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

interface Props {
    ips: App.Http.Data.MinecraftPlayerIpData[],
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
