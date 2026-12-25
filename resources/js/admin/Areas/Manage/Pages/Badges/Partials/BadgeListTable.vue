<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import BooleanCheck from '@/admin/Components/Ui/BooleanCheck.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    badges: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'display_name', label: 'Display Name' },
    { key: 'unicode_icon', label: 'Unicode Icon' },
    { key: 'accounts_count', label: 'Accounts', sortable: false },
    { key: 'list_hidden', label: 'Hidden in List' },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'updated_at', label: 'Updated At', type: 'datetime' as const },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.badges" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.badges">
        <template #accounts_count="{ item }">
            <Link
                prefetch
                :href="Routes.manage.badges.accounts(item.id)"
                class="text-primary-active underline-offset-2 underline"
            >
                {{ item.accounts_count }}
            </Link>
        </template>

        <template #list_hidden="{ item }">
            <BooleanCheck :value="item.list_hidden" />
        </template>

        <template #actions="{ item }" v-if="can('web.manage.badges.edit')">
            <LinkButton
                :href="Routes.manage.badges.edit(item.id)"
                variant="outline"
                size="sm"
            >
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
