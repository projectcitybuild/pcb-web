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
    cosmetics: App.Http.Data.Admin.Manage.Shop.AdminCosmeticData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: '#' },
    { key: 'name', label: 'Name', sortable: false },
    { key: 'slot_label', label: 'Type', sortable: false },
    { key: 'key', label: 'ID' },
    { key: 'status', label: 'Status', sortable: false },
]
const statusVariants = {
    draft: 'default',
    changed: 'warning',
    published: 'success',
    retired: 'danger',
} as const
</script>

<template>
    <DataTable :fields="fields" :rows="props.cosmetics" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.sparkles">
        <template #key="{ item }">
            <span class="font-mono">{{ item.key }}</span>
        </template>

        <template #status="{ item }">
            <Pill :variant="statusVariants[item.status]">{{ item.status_label }}</Pill>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.shop.edit')">
            <LinkButton :href="Routes.manage.cosmetics.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
