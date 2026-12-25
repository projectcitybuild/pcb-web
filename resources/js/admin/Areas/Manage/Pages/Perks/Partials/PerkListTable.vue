<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'
import { Routes } from '@/admin/Navigation/Routes'

interface Props extends SortableTableProps {
    perks: App.Http.Data.Admin.Manage.Shop.AdminPerkData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
    { key: 'additional_homes', label: 'Extra Homes' },
    { key: 'permission_nodes', label: 'Permission Nodes', sortable: false },
    { key: 'stacking', label: 'Buying Again' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.perks" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.gift">
        <template #permission_nodes="{ item }">
            {{ item.permission_nodes.join(', ') || '-' }}
        </template>

        <template #stacking="{ item }">
            <template v-if="item.stacking === 'extend'">Adds time</template>
            <template v-else>Adds amount{{ item.max_quantity ? `, up to ${item.max_quantity}` : '' }}</template>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.shop.edit')">
            <LinkButton :href="Routes.manage.perks.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
