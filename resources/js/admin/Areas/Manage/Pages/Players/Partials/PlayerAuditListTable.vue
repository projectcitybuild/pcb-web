<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import LinkButton from '../../../../../Components/LinkButton.vue'
import SvgIcon from '../../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

interface Props {
    audits: App.Http.Data.AdminAuditListEntryData[]
}

defineProps<Props>()

const fields = [
    { key: 'actor', label: 'Actor' },
    { key: 'action', label: 'Action' },
    { key: 'event', label: 'Event' },
    { key: 'subject', label: 'Subject' },
    { key: 'createdAt', label: 'Time' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="audits" :empty-icon="Icons.auditLogs">
        <template #createdAt="{ item }">
            <RelativeTime :value="item.createdAt" />
        </template>

        <template #actions="{ item }">
            <LinkButton :href="item.showUrl" variant="secondary" size="sm">
                <SvgIcon :svg="Icons.chevronRight" class="size-4" aria-hidden="true" />
            </LinkButton>
        </template>
    </DataTable>
</template>
