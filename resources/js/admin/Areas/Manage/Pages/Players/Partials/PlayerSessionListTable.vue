<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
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
    <DataTable :fields="fields" :rows="sessions" show-index :empty-icon="Icons.clock">
        <template #starts_at="{ item }">
            <RelativeTime :value="item.starts_at" fallback="Unknown" />
        </template>

        <template #ends_at="{ item }">
            <RelativeTime :value="item.ends_at" fallback="In progress" />
        </template>

        <template #seconds="{ item }">
            {{ item.seconds === null ? '—' : formatDuration(item.seconds) }}
        </template>
    </DataTable>
</template>
