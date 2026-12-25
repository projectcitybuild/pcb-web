<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import PurchaseListTable from './Partials/PurchaseListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Purchases/PurchaseList']>()

const itemCount = ref(0)
</script>

<template>
    <Head title="Manage Purchases" />

    <div class="space-y-6">
        <PageHeader title="Purchases" description="Review what players bought with in-game currency." />

        <ListPage
            :count="purchases ? itemCount : undefined"
            :total="purchases?.total"
            count-label="purchases"
        >
            <Deferred data="purchases">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="purchases"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <PurchaseListTable
                        :purchases="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
