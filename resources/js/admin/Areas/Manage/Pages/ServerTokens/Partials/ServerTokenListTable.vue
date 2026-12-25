<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    tokens: App.Http.Data.Admin.Manage.Servers.AdminServerTokenData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'token', label: 'Token', sortable: false },
    { key: 'server', label: 'Server' },
    { key: 'description', label: 'Description' },
    { key: 'allowed_ips', label: 'Allowed IPs', sortable: false },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'updated_at', label: 'Updated At', type: 'datetime' as const },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.tokens" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.tokens">
        <template #token>
            <span class="font-mono">***</span>
        </template>

        <template #server="{ item }">
            <span><Link prefetch :href="Routes.manage.servers.edit(item.server_id)">{{ item.server_name }}</Link></span>
        </template>

        <template #allowed_ips="{ item }">
            <span v-if="!item.allowed_ips">*</span>
            <ul v-else>
                <li v-for="ip in item.allowed_ips.split(',')">{{ ip }}</li>
            </ul>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.server_tokens.edit')">
            <LinkButton :href="Routes.manage.serverTokens.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
