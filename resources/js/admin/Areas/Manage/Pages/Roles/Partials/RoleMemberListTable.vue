<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    accounts: App.Http.Data.Admin.Manage.Accounts.AdminAccountData[],
}

const props = defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'username', label: 'Username' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.accounts" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.users">
        <template #username="{ item }">
            <Link
                prefetch
                :href="Routes.manage.accounts.show(item.id)"
                class="text-primary font-bold"
            >
                {{ item.username }}
            </Link>
        </template>
    </DataTable>
</template>
