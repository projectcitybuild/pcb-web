<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import SvgIcon, { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    events: App.Http.Data.Admin.Manage.Events.AdminEventData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'title', label: 'Title' },
    { key: 'starts_on', label: 'Starts' },
    { key: 'ends_on', label: 'Ends' },
    { key: 'trophies_count', label: 'Trophies', sortable: false },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.events" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.event">
        <template #trophies_count="{ item }">
            <Link
                v-if="can('web.manage.trophies.view')"
                :href="Routes.manage.trophies.listForEvent(item.id)"
                class="text-primary-active underline-offset-2 underline"
            >
                {{ item.trophies_count }}
            </Link>
            <template v-else>{{ item.trophies_count }}</template>
        </template>

        <template #actions="{ item }" v-if="can('web.manage.events.edit')">
            <LinkButton
                :href="Routes.manage.events.edit(item.id)"
                variant="outline"
                size="sm"
            >
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
