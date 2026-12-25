<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import CurrencyPaymentListTable from './Partials/CurrencyPaymentListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/CurrencyPayments/CurrencyPaymentList']>()

const itemCount = ref(0)
</script>

<template>
    <Head title="Currency Payments" />

    <div class="space-y-6">
        <PageHeader title="Currency payments" description="Review payments for in-game currency, refunds and disputes." />

        <ListPage
            :count="payments ? itemCount : undefined"
            :total="payments?.total"
            count-label="payments"
        >
            <Deferred data="payments">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="payments"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <CurrencyPaymentListTable
                        :payments="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
