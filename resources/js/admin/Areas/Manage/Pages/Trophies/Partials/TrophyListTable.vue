<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import SvgIcon, { Icons } from '../../../../../Components/SvgIcon.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import LinkButton from '../../../../../Components/LinkButton.vue'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'

interface Props extends SortableTableProps {
    trophies: App.Http.Data.AdminTrophyData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'account', label: 'Account', sortable: false },
    { key: 'event_title', label: 'Event', sortable: false },
    { key: 'placement', label: 'Placement' },
    { key: 'awarded_on', label: 'Awarded' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.trophies" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.trophy">
        <template #account="{ item }">
            <Link
                v-if="can('web.manage.accounts.view')"
                :href="Routes.manage.accounts.show(item.account.id)"
                class="text-primary font-bold"
            >
                {{ item.account.username }}
            </Link>
            <template v-else>{{ item.account.username }}</template>
        </template>

        <template #placement="{ item }">{{ item.placement ?? '—' }}</template>

        <template #awarded_on="{ item }">{{ item.awarded_on ?? '—' }}</template>

        <template #actions="{ item }" v-if="can('web.manage.trophies.edit')">
            <LinkButton
                :href="Routes.manage.trophies.edit(item.id)"
                variant="outline"
                size="sm"
            >
                <SvgIcon :svg="Icons.pencil" class="size-4" aria-hidden="true" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
