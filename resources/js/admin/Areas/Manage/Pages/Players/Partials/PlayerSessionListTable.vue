<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import { formatDuration } from '../../../../../Utilities/DateFormatter'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

interface Props {
    sessions: App.Http.Data.MinecraftPlayerSessionData[]
}

defineProps<Props>()

const fields = [
    { key: 'starts_at', label: 'Started' },
    { key: 'ends_at', label: 'Ended' },
    { key: 'seconds', label: 'Duration' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="sessions" show-index>
        <template #starts_at="{ item }">
            <RelativeTime :value="item.starts_at" fallback="Unknown" />
        </template>

        <template #ends_at="{ item }">
            <RelativeTime :value="item.ends_at" />
        </template>

        <template #seconds="{ item }">
            {{ formatDuration(item.seconds) }}
        </template>
    </DataTable>
</template>
