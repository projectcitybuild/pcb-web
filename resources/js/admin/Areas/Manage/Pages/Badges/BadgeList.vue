<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import BadgeListTable from './Partials/BadgeListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Badges/BadgeList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Badges"/>

    <div class="space-y-6">
        <PageHeader title="Badges" description="Manage player badges and achievements.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.badges.edit')"
                    :href="Routes.manage.badges.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Badge
                </LinkButton>
            </template>
        </PageHeader>

        <section>

            <ListPage
                :count="badges ? itemCount : undefined"
                :total="badges?.total"
                count-label="badges"
            >
            <Deferred data="badges">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="badges"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <BadgeListTable
                        :badges="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
            </ListPage>
        </section>
    </div>
</template>
