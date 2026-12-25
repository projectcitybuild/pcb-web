<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import Pill from '@/admin/Components/Ui/Pill.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    bans: App.Http.Data.Admin.Manage.Bans.AdminGameIPBanData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'status', label: 'Status', sortable: false },
    { key: 'ip_address', label: 'IP Address' },
    { key: 'reason', label: 'Reason' },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
]
function isActive(ban: App.Http.Data.Admin.Manage.Bans.AdminGameIPBanData) {
    return ban.unbanned_at == null
}
</script>

<template>
    <DataTable :fields="fields" :rows="props.bans" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.ban">
        <template #status="{ item }">
            <Pill dot :variant="isActive(item) ? 'danger' : 'default'">
                {{ isActive(item) ? 'Active' : 'Expired' }}
            </Pill>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.ip_bans.edit')">
            <LinkButton :href="Routes.manage.ipBans.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
