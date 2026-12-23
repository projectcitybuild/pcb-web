<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import PerkListTable from './Partials/PerkListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import ListPage from '../../../../Components/ListPage.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import SvgIcon from '../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../Composables/usePermissions'
import LinkButton from '../../../../Components/LinkButton.vue'
import { Routes } from '../../../../Navigation/Routes'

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
