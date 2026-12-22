<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import BooleanCheck from '../../../../../Components/BooleanCheck.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'
import usePermissions from '../../../../../Composables/usePermissions'

interface Props extends SortableTableProps {
    accounts: App.Http.Data.AdminAccountData[],
}
const props = defineProps<Props>()
const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'username', label: 'Username' },
    { key: 'email', label: 'Email', sortable: can('web.manage.accounts.view_email') },
    { key: 'activated', label: 'Activated' },
    { key: 'has_player', label: 'Has Player', sortable: false },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'updated_at', label: 'Updated At', type: 'datetime' as const },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.accounts" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.users">
        <template #activated="{ item }">
            <BooleanCheck :value="item.activated" />
        </template>

        <template #has_player="{ item }">
            <BooleanCheck :value="(item.minecraft_account?.length ?? 0) > 0" />
        </template>

        <template #username="{ item }">
            <Link
                prefetch
                :href="Routes.manage.accounts.show(item.id)"
                class="font-medium text-primary-active underline-offset-2 font-semibold underline"
            >
                {{ item.username }}
            </Link>
        </template>
    </DataTable>
</template>
