<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import MinecraftAvatar from '../../../../../Components/MinecraftAvatar.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'

interface Props extends SortableTableProps {
    players: App.Http.Data.MinecraftPlayerData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'skin', label: 'Skin', sortable: false },
    { key: 'uuid', label: 'UUID' },
    { key: 'alias', label: 'Last Known Alias' },
    { key: 'linked_account', label: 'Linked Account', sortable: false },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'updated_at', label: 'Updated At', type: 'datetime' as const },
    { key: 'last_seen_at', label: 'Last Seen At', type: 'datetime' as const }
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.players" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.users">
        <template #skin="{ item }">
            <MinecraftAvatar :uuid="item.uuid" :size="32"/>
        </template>

        <template #uuid="{ item }">
            <Link
                prefetch
                :href="Routes.manage.players.show(item.id)"
                class="text-primary font-semibold underline-offset-2 underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                {{ item.uuid }}
            </Link>
        </template>

        <template #linked_account="{ item }">
            <Link
                prefetch
                v-if="item.account"
                :href="Routes.manage.accounts.show(item.account?.id)"
                class="text-primary font-semibold underline-offset-2 underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                {{ item.account?.username }}
            </Link>
        </template>
    </DataTable>
</template>
