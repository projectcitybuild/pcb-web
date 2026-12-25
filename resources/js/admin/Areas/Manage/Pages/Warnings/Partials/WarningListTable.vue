<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import Pill from '@/admin/Components/Ui/Pill.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import MinecraftAvatar from '@/admin/Components/Minecraft/MinecraftAvatar.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'

interface Props extends SortableTableProps {
    warnings: App.Http.Data.Admin.Manage.Warnings.AdminPlayerWarningData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'player', label: 'Player', sortable: false },
    { key: 'reason', label: 'Reason' },
    { key: 'created_at', label: 'Created At', type: 'datetime' as const },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.warnings" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.warning">
        <template #player="{ item }">
            <div class="px-4 py-3 flex flex-row items-center gap-2">
                <MinecraftAvatar :uuid="item.warned_player.uuid" :size="16"/>
                <Link
                    prefetch
                    :href="Routes.manage.players.show(item.warned_player.id)"
                    class="text-primary"
                >
                    {{ item.warned_player.alias ?? '-' }}
                </Link>
            </div>
        </template>

        <template #actions="{ item }">
            <LinkButton :href="Routes.manage.warnings.edit(item.id)" v-if="can('web.manage.warnings.edit')" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
