<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import ShopItemListTable from './Partials/ShopItemListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Routes } from '@/admin/Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ShopItems/ShopItemList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Shop Items" />

    <div class="space-y-6">
        <PageHeader title="Shop items" description="Manage what players buy with in-game currency.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.shop.edit')"
                    :href="Routes.manage.shopItems.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Item
                </LinkButton>
            </template>
        </PageHeader>

        <ListPage
            :count="items ? itemCount : undefined"
            :total="items?.total"
            count-label="items"
        >
            <Deferred data="items">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="items"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <ShopItemListTable
                        :items="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
