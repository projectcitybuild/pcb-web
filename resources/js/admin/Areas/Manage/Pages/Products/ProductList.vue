<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import ProductListTable from './Partials/ProductListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Routes } from '@/admin/Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Products/ProductList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Currency Packs" />

    <div class="space-y-6">
        <PageHeader title="Currency packs" description="Manage the in-game currency that players buy with real money.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.shop.edit')"
                    :href="Routes.manage.products.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Pack
                </LinkButton>
            </template>
        </PageHeader>

        <ListPage
            :count="products ? itemCount : undefined"
            :total="products?.total"
            count-label="packs"
        >
            <Deferred data="products">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="products"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <ProductListTable
                        :products="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
