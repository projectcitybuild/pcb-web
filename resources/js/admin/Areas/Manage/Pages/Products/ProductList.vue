<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import ProductListTable from './Partials/ProductListTable.vue'
import InfinitePagination from '@/admin/Components/InfinitePagination.vue'
import ListPage from '@/admin/Components/ListPage.vue'
import PageHeader from '@/admin/Components/PageHeader.vue'
import TableSkeleton from '@/admin/Components/TableSkeleton.vue'
import SvgIcon from '@/admin/Components/SvgIcon.vue'
import { Icons } from '@/admin/Components/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/LinkButton.vue'
import { Routes } from '@/admin/Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Products/ProductList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Products" />

    <div class="space-y-6">
        <PageHeader title="Products" description="Manage what is sold in the shop.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.shop.edit')"
                    :href="Routes.manage.products.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Product
                </LinkButton>
            </template>
        </PageHeader>

        <ListPage
            :count="products ? itemCount : undefined"
            :total="products?.total"
            count-label="products"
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
