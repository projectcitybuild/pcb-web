<script setup lang="ts">
import DataTable from '@/admin/Components/Table/DataTable.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import Pill from '@/admin/Components/Ui/Pill.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'
import { Routes } from '@/admin/Navigation/Routes'

interface Props extends SortableTableProps {
    items: App.Http.Data.Admin.Manage.Shop.AdminShopItemData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
    { key: 'price', label: 'Price (in-game currency)' },
    { key: 'perks', label: 'Perks', sortable: false },
    { key: 'is_listed', label: 'Status' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.items" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.cube">
        <template #price="{ item }">{{ item.price.toLocaleString() }}</template>

        <template #perks="{ item }">
            <ul>
                <li v-for="perk in item.perks" :key="perk.perk_id">{{ perk.name }} ({{ perk.duration_label }})</li>
            </ul>
        </template>

        <template #is_listed="{ item }">
            <Pill dot :variant="item.is_listed ? 'success' : 'default'">
                {{ item.is_listed ? 'For sale' : 'Hidden' }}
            </Pill>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.shop.edit')">
            <LinkButton :href="Routes.manage.shopItems.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
