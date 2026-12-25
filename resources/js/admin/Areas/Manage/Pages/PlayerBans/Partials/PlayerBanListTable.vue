<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import MinecraftAvatar from '@/admin/Components/Minecraft/MinecraftAvatar.vue'
import PlayerBanStatus from './PlayerBanStatus.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    bans: App.Http.Data.Admin.Manage.Bans.AdminGamePlayerBanData[],
}
const props = defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'status', label: 'Status', sortable: false },
    { key: 'player', label: 'Player', sortable: false },
    { key: 'reason', label: 'Reason' },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'expires_at', label: 'Expires At', type: 'datetime' as const, emptyLabel: 'Never' },
]

const { can } = usePermissions()
</script>

<template>
    <DataTable :fields="fields" :rows="props.bans" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.playerBan">
        <template #status="{ item }">
            <PlayerBanStatus :ban="item" />
        </template>

        <template #player="{ item }">
            <div class="px-4 py-3 flex flex-row items-center gap-2">
                <MinecraftAvatar :uuid="item.banned_player.uuid" :size="16"/>
                <Link
                    prefetch
                    :href="Routes.manage.players.show(item.banned_player.id)"
                    class="text-primary"
                >
                    {{ item.banned_player.alias ?? '-' }}
                </Link>
            </div>
        </template>

        <template #actions="{ item }">
            <LinkButton :href="Routes.manage.playerBans.edit(item.id)" v-if="can('web.manage.uuid_bans.edit')" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
