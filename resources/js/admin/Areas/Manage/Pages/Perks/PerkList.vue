<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import PerkListTable from './Partials/PerkListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { Routes } from '@/admin/Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Perks/PerkList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Perks" />

    <div class="space-y-6">
        <PageHeader title="Perks" description="Manage the extras that accounts can be given in-game.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.shop.edit')"
                    :href="Routes.manage.perks.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Perk
                </LinkButton>
            </template>
        </PageHeader>

        <ListPage
            :count="perks ? itemCount : undefined"
            :total="perks?.total"
            count-label="perks"
        >
            <Deferred data="perks">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="perks"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <PerkListTable
                        :perks="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
