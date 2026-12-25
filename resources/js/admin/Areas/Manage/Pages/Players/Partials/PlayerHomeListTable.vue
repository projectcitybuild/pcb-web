<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import usePermissions from '@/admin/Composables/usePermissions'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import CopyIconButton from '@/admin/Components/Ui/CopyIconButton.vue'
import { formatLocationCoordinates } from '@/admin/Utilities/LocationCoordinates'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    homes: App.Http.Data.Api.v3.Players.Homes.MinecraftHomeData[],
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
    { key: 'pitch', label: 'Pitch' },
    { key: 'yaw', label: 'Yaw' },
    { key: 'created_at', label: 'Created At' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.homes" :empty-icon="Icons.home">
        <template #x="{ item }">
            {{ Math.round(item.x) }}
        </template>
        <template #y="{ item }">
            {{ Math.round(item.y) }}
        </template>
        <template #z="{ item }">
            {{ Math.round(item.z) }}
        </template>
        <template #pitch="{ item }">
            {{ Number(item.pitch).toFixed(2) }}
        </template>
        <template #yaw="{ item }">
            {{ Number(item.yaw).toFixed(2) }}
        </template>
        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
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
