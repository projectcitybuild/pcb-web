<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import ConfirmDialog from '../../../../../Components/ConfirmDialog.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import OutlinedButton from '../../../../../Components/OutlinedButton.vue'
import Pill from '../../../../../Components/Pill.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import type { SortableTableProps } from '../../../../../Composables/useTableSorting'
import { Routes } from '../../../../../Navigation/Routes'

type Purchase = App.Http.Data.AdminPurchaseData
type PillVariant = 'default' | 'danger' | 'success' | 'warning'

interface Props extends SortableTableProps {
    purchases: Purchase[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'account_username', label: 'Account', sortable: false },
    { key: 'product_name', label: 'Product', sortable: false },
    { key: 'amount_paid', label: 'Paid', sortable: false },
    { key: 'payment_status', label: 'Payment', sortable: false },
    { key: 'perk_status', label: 'Perks', sortable: false },
    { key: 'created_at', label: 'Bought', type: 'datetime' as const },
]

const paymentStatuses: Record<string, { label: string, variant: PillVariant }> = {
    paid: { label: 'Paid', variant: 'success' },
    partially_refunded: { label: 'Partly refunded', variant: 'warning' },
    refunded: { label: 'Refunded', variant: 'default' },
    disputed: { label: 'Disputed', variant: 'danger' },
}
const perkStatuses: Record<string, { label: string, variant: PillVariant }> = {
    pending: { label: 'Not delivered', variant: 'warning' },
    granted: { label: 'Delivered', variant: 'success' },
    revoked: { label: 'Revoked', variant: 'default' },
}

const revokeDialog = ref<InstanceType<typeof ConfirmDialog>>()
const purchaseToRevoke = ref<Purchase | null>(null)
const revokeMessage = computed(() => {
    const purchase = purchaseToRevoke.value

    return `This removes the perks from purchase #${purchase?.id} (${purchase?.product_name}) and cannot be undone. It does not refund the payment.`
})

function requestRevoke(purchase: Purchase): void {
    purchaseToRevoke.value = purchase
    revokeDialog.value?.open()
}

function revoke(): void {
    const purchase = purchaseToRevoke.value

    revokeDialog.value?.close()

    if (purchase) {
        router.post(Routes.manage.purchases.revoke(purchase.id), {}, { preserveScroll: true })
    }
}
</script>

<template>
    <div>
        <DataTable :fields="fields" :rows="props.purchases" :sort="props.sort" :direction="props.direction" :on-sort="props.onSort" :empty-icon="Icons.cash">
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

            <template #payment_status="{ item }">
                <Pill dot :variant="paymentStatuses[item.payment_status].variant">
                    {{ paymentStatuses[item.payment_status].label }}{{ item.amount_refunded ? ` (${item.amount_refunded})` : '' }}
                </Pill>
            </template>

            <template #perk_status="{ item }">
                <Pill dot :variant="perkStatuses[item.perk_status].variant">
                    {{ perkStatuses[item.perk_status].label }}
                </Pill>
            </template>

            <template #actions="{ item }" v-if="can('web.manage.shop.edit')">
                <OutlinedButton v-if="item.perk_status === 'granted'" variant="danger" @click="requestRevoke(item)">
                    Revoke perks
                </OutlinedButton>
            </template>
        </DataTable>

        <ConfirmDialog
            ref="revokeDialog"
            title="Revoke perks?"
            :message="revokeMessage"
            confirm-title="Revoke perks"
            :on-confirm="revoke"
        />
    </div>
</template>
