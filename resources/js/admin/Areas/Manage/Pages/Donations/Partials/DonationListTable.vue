<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Link } from '@inertiajs/vue3'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import { computed } from 'vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'
import { formatCents } from '@/admin/Utilities/MoneyFormatter'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

interface Props extends SortableTableProps {
    donations: App.Http.Data.Admin.Manage.Donations.AdminDonationData[],
}
const props = defineProps<Props>()

const formatCurrency = (amount?: number, currency?: string): string => {
    if (amount === undefined || !currency) {
        return 'Not available'
    }

    const formatter = new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
        currencyDisplay: 'code',
    })
    const fractionDigits = formatter.resolvedOptions().maximumFractionDigits ?? 2

    return formatter.format(amount / (10 ** fractionDigits))
}

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'account', label: 'Account', sortable: false },
    { key: 'original_amount', label: 'Original / Unit', sortable: false },
    { key: 'paid_amount', label: 'Paid / Unit', sortable: false },
    { key: 'payment.unit_quantity', label: 'Unit Quantity', sortable: false },
    { key: 'total_paid_amount', label: 'Total Paid', sortable: false },
    { key: 'amount', label: 'Recorded Amount' },
    { key: 'created_at', label: 'Date' },
]
const rows = computed(
    () => props.donations.map((donation) => ({
        ...donation,
        amount: `${formatCents(donation.amount)} USD`,
        total_paid_amount: donation.payment
            ? donation.payment.paid_unit_amount * donation.payment.unit_quantity
            : undefined,
    }))
)
</script>

<template>
    <DataTable :fields="fields" :rows="rows" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.cash">
        <template #account="{ item }">
            <Link
                prefetch
                :href="Routes.manage.accounts.show(item.account?.id)"
                class="text-primary"
            >
                {{ item.account?.username }}
            </Link>
        </template>

        <template #original_amount="{ item }">
            {{ formatCurrency(item.payment?.original_unit_amount, item.payment?.original_currency) }}
        </template>

        <template #paid_amount="{ item }">
            {{ formatCurrency(item.payment?.paid_unit_amount, item.payment?.paid_currency) }}
        </template>

        <template #total_paid_amount="{ item }">
            {{ formatCurrency(item.total_paid_amount, item.payment?.paid_currency) }}
        </template>

        <template #created_at="{ item }">
            <RelativeTime :value="item.created_at" />
        </template>

        <template #actions="{ item }">
            <LinkButton :href="Routes.manage.donations.edit(item.id)" variant="outline" size="sm">
                <SvgIcon :svg="Icons.pencil" />
                Edit
            </LinkButton>
        </template>
    </DataTable>
</template>
