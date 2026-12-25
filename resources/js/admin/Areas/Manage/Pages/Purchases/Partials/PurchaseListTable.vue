<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import ConfirmDialog from '@/admin/Components/Ui/ConfirmDialog.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import Pill from '@/admin/Components/Ui/Pill.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import type { SortableTableProps } from '@/admin/Composables/useTableSorting'
import { Routes } from '@/admin/Navigation/Routes'

type Purchase = App.Http.Data.Admin.Manage.Shop.AdminPurchaseData
type PillVariant = 'default' | 'danger' | 'success' | 'warning'

interface Props extends SortableTableProps {
    purchases: Purchase[],
}
const props = defineProps<Props>()

const { can } = usePermissions()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'account_username', label: 'Account', sortable: false },
    { key: 'item_name', label: 'Item', sortable: false },
    { key: 'price', label: 'Price (in-game currency)', sortable: false },
    { key: 'status', label: 'Status', sortable: false },
    { key: 'created_at', label: 'Bought', type: 'datetime' as const },
]

const statuses: Record<string, { label: string, variant: PillVariant }> = {
    delivered: { label: 'Delivered', variant: 'success' },
    refunded: { label: 'Refunded', variant: 'default' },
    revoked: { label: 'Revoked', variant: 'danger' },
}

const dialog = ref<InstanceType<typeof ConfirmDialog>>()
const selected = ref<{ purchase: Purchase, isRefund: boolean } | null>(null)
const title = computed(() => selected.value?.isRefund ? 'Refund purchase?' : 'Revoke purchase?')
const message = computed(() => {
    if (!selected.value) {
        return ''
    }
    const { purchase, isRefund } = selected.value
    const currency = isRefund
        ? `gives ${purchase.price.toLocaleString()} in-game currency back`
        : 'does not give the in-game currency back'

    return `This removes the perks from purchase #${purchase.id} (${purchase.item_name}) and ${currency}. It cannot be undone.`
})

function request(purchase: Purchase, isRefund: boolean): void {
    selected.value = { purchase, isRefund }
    dialog.value?.open()
}

function confirm(): void {
    const selection = selected.value

    dialog.value?.close()

    if (selection) {
        router.post(
            Routes.manage.purchases.revoke(selection.purchase.id),
            { is_refund: selection.isRefund },
            { preserveScroll: true },
        )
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

            <template #price="{ item }">{{ item.price.toLocaleString() }}</template>

            <template #status="{ item }">
                <Pill dot :variant="statuses[item.status].variant">{{ statuses[item.status].label }}</Pill>
            </template>

            <template #actions="{ item }" v-if="can('web.manage.shop.edit')">
                <div v-if="item.status === 'delivered'" class="flex gap-2">
                    <OutlinedButton variant="secondary" @click="request(item, true)">Refund</OutlinedButton>
                    <OutlinedButton variant="danger" @click="request(item, false)">Revoke</OutlinedButton>
                </div>
            </template>
        </DataTable>

        <ConfirmDialog
            ref="dialog"
            :title="title"
            :message="message"
            :confirm-title="selected?.isRefund ? 'Refund' : 'Revoke'"
            :on-confirm="confirm"
        />
    </div>
</template>
