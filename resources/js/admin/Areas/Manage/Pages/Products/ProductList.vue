<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import ProductListTable from './Partials/ProductListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import ListPage from '../../../../Components/ListPage.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import SvgIcon from '../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../Composables/usePermissions'
import LinkButton from '../../../../Components/LinkButton.vue'
import { Routes } from '../../../../Navigation/Routes'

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
