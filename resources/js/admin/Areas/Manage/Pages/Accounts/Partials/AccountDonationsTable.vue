<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import FilledButton from '@/admin/Components/FilledButton.vue'
import OutlinedButton from '@/admin/Components/OutlinedButton.vue'
import DataTable from '@/admin/Components/DataTable.vue'
import { Icons } from '@/admin/Components/SvgIcon.vue'
import RelativeTime from '@/admin/Components/RelativeTime.vue'

interface Props {
    donations: App.Http.Data.AdminDonationData[],
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'amount', label: 'Amount' },
    { key: 'created_at', label: 'Date' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="donations" empty-message="No donations" :empty-icon="Icons.cash">
        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
        </template>
        <template #actions="{ item }">
                <LinkButton :href="Routes.manage.donations.edit(item.id)" variant="outline" size="sm">
                    Edit
                </LinkButton>
        </template>
    </DataTable>
</template>
