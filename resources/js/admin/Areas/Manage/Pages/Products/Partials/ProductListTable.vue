<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import LinkButton from '../../../../../Components/LinkButton.vue'
import Pill from '../../../../../Components/Pill.vue'
import SvgIcon from '../../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'
import { Routes } from '../../../../../Navigation/Routes'

interface Props extends SortableTableProps {
    products: App.Http.Data.AdminProductData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
    { key: 'price', label: 'Price' },
    { key: 'perks', label: 'Perks', sortable: false },
    { key: 'is_listed', label: 'Status' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.products" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.cube">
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
            <LinkButton :href="Routes.manage.products.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
