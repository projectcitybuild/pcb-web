<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import { formatDuration } from '@/admin/Utilities/DateFormatter'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    sessions: App.Http.Data.Admin.Manage.Players.MinecraftPlayerSessionData[]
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
