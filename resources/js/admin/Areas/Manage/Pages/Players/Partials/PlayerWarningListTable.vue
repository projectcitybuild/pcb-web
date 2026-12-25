<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props {
    warnings: App.Http.Data.Admin.Manage.Warnings.AdminPlayerWarningData[],
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'reason', label: 'Reason' },
    { key: 'created_at', label: 'Created At' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="warnings" :empty-icon="Icons.warning">
        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
        </template>
        <template #actions="{ item }">
            <LinkButton :href="Routes.manage.warnings.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
