<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'

interface Props {
    trophies: App.Http.Data.Admin.Manage.Trophies.AdminTrophyData[],
}
defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'event_title', label: 'Event' },
    { key: 'placement', label: 'Placement' },
    { key: 'awarded_on', label: 'Awarded' },
]
</script>

<template>
    <DataTable
        :fields="fields"
        :rows="trophies"
        empty-message="No trophies awarded"
        :empty-icon="Icons.trophy"
    >
        <template #placement="{ item }">{{ item.placement ?? '—' }}</template>
        <template #awarded_on="{ item }">{{ item.awarded_on ?? '—' }}</template>
        <template #actions="{ item }" v-if="can('web.manage.trophies.edit')">
            <LinkButton :href="Routes.manage.trophies.edit(item.id)" variant="outline" size="sm">Edit</LinkButton>
        </template>
    </DataTable>
</template>
