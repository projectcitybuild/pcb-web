<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import LinkButton from '../../../../../Components/LinkButton.vue'
import SvgIcon from '../../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import CopyIconButton from '../../../../../Components/CopyIconButton.vue'
import { formatLocationCoordinates } from '../../../../../Utilities/LocationCoordinates'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'

interface Props extends SortableTableProps {
    warps: App.Http.Data.MinecraftWarpData[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'name', label: 'Name' },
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
    <DataTable :fields="fields" :rows="props.warps" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.warp">
        <template #actions="{ item }">
            <div class="flex items-center justify-end gap-2">
                <CopyIconButton
                    :text="formatLocationCoordinates([item.x, item.y, item.z, item.yaw, item.pitch])"
                    label="location coordinates"
                />
                <LinkButton
                    v-if="can('web.manage.warps.edit')"
                    :href="Routes.manage.warps.edit(item.id)"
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
