<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import LinkButton from '../../../../../Components/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import FilledButton from '../../../../../Components/FilledButton.vue'
import OutlinedButton from '../../../../../Components/OutlinedButton.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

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
