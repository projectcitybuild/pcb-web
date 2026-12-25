<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import Pill from '@/admin/Components/Ui/Pill.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'
import { Routes } from '@/admin/Navigation/Routes'

type PillVariant = 'default' | 'danger' | 'success' | 'warning'

interface Props extends SortableTableProps {
    payments: App.Http.Data.Admin.Manage.Shop.AdminCurrencyPaymentData[],
}
const props = defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'account_username', label: 'Account', sortable: false },
    { key: 'product_name', label: 'Pack', sortable: false },
    { key: 'amount_paid', label: 'Paid', sortable: false },
    { key: 'payment_status', label: 'Payment', sortable: false },
    { key: 'currency_amount', label: 'In-game currency', sortable: false },
    { key: 'currency_status', label: 'Delivery', sortable: false },
    { key: 'created_at', label: 'Bought', type: 'datetime' as const },
]

const paymentStatuses: Record<string, { label: string, variant: PillVariant }> = {
    paid: { label: 'Paid', variant: 'success' },
    partially_refunded: { label: 'Partly refunded', variant: 'warning' },
    refunded: { label: 'Refunded', variant: 'default' },
    disputed: { label: 'Disputed', variant: 'danger' },
}
const currencyStatuses: Record<string, { label: string, variant: PillVariant }> = {
    pending: { label: 'Not delivered', variant: 'warning' },
    credited: { label: 'Delivered', variant: 'success' },
    reversed: { label: 'Taken back', variant: 'default' },
}
</script>

<template>
    <div>
        <DataTable :fields="fields" :rows="props.payments" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.cash">
            <template #account_username="{ item }">
                <Link
                    v-if="item.account_id"
                    :href="Routes.manage.accounts.show(item.account_id)"
                    class="text-primary-active underline underline-offset-2"
                >
                    {{ item.account_username || `Account #${item.account_id}` }}
                </Link>
                <template v-else>-</template>
            </template>

            <template #currency_amount="{ item }">{{ item.currency_amount?.toLocaleString() ?? '-' }}</template>

            <template #payment_status="{ item }">
                <Pill dot :variant="paymentStatuses[item.payment_status].variant">
                    {{ paymentStatuses[item.payment_status].label }}{{ item.amount_refunded ? ` (${item.amount_refunded})` : '' }}
                </Pill>
            </template>

            <template #currency_status="{ item }">
                <Pill dot :variant="currencyStatuses[item.currency_status].variant">
                    {{ currencyStatuses[item.currency_status].label }}
                </Pill>
            </template>
        </DataTable>
    </div>
</template>
