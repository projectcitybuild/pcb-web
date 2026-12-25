<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Link } from '@inertiajs/vue3'
import MinecraftAvatar from '@/admin/Components/Minecraft/MinecraftAvatar.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import CopyIconButton from '@/admin/Components/Ui/CopyIconButton.vue'
import { formatLocationCoordinates } from '@/admin/Utilities/LocationCoordinates'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    homes: App.Http.Data.Api.v3.Players.Homes.MinecraftHomeData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
    { key: 'player', label: 'Player', sortable: false },
    { key: 'world_name', label: 'World' },
    { key: 'x', label: 'x' },
    { key: 'y', label: 'y' },
    { key: 'z', label: 'z' },
    { key: 'pitch', label: 'pitch' },
    { key: 'yaw', label: 'yaw' },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
    { key: 'updated_at', label: 'Updated At', type: 'datetime' as const },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.homes" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.home">
        <template #player="{ item }">
            <div class="flex flex-row items-center gap-3">
                <MinecraftAvatar v-if="item.player?.uuid" :uuid="item.player.uuid" :size="32"/>
                <Link
                    prefetch
                    :href="Routes.manage.players.show(item.player?.id)"
                    class="text-primary font-semibold underline"
                >
                    {{ item.player?.alias ?? "-" }}
                </Link>
            </div>
        </template>

        <template #actions="{ item }">
            <div class="flex items-center justify-end gap-2">
                <CopyIconButton
                    :text="formatLocationCoordinates([item.x, item.y, item.z, item.yaw, item.pitch])"
                    label="location coordinates"
                />
                <LinkButton
                    v-if="can('web.manage.homes.edit')"
                    :href="Routes.manage.homes.edit(item.id)"
                    variant="outline"
                    size="sm"
                >
                    <SvgIcon :svg="Icons.pencil" aria-hidden="true" />
                    Edit
                </LinkButton>
            </div>
        </template>
    </DataTable>
</template>
