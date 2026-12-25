<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    audits: App.Http.Data.Admin.Auditing.Activity.AdminAuditListEntryData[]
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
