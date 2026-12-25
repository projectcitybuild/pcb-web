<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import SvgIcon, { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    milestones: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'display_name', label: 'Display Name' },
    { key: 'unicode_icon', label: 'Unicode Icon', sortable: false },
    { key: 'type_label', label: 'Type', sortKey: 'type' },
    { key: 'requirement', label: 'Requirement', sortKey: 'threshold' },
    { key: 'accounts_count', label: 'Accounts Reached', sortable: false },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.milestones" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.hourglass">
        <template #actions="{ item }" v-if="can('web.manage.milestones.edit')">
            <LinkButton
                :href="Routes.manage.milestones.edit(item.id)"
                variant="outline"
                size="sm"
            >
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
