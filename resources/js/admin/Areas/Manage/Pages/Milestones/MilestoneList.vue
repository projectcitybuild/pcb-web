<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import MilestoneListTable from './Partials/MilestoneListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SvgIcon, { Icons } from '../../../../Components/SvgIcon.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import { ref } from 'vue'
import usePermissions from '../../../../Composables/usePermissions'
import PageHeader from '../../../../Components/PageHeader.vue'
import ListPage from '../../../../Components/ListPage.vue'
import LinkButton from '../../../../Components/LinkButton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Milestones/MilestoneList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Milestones" />

    <div class="space-y-6">
        <PageHeader title="Milestones" description="Accounts reach these automatically. New ones are checked every hour.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.milestones.edit')"
                    :href="Routes.manage.milestones.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Milestone
                </LinkButton>
            </template>
        </PageHeader>

        <section>
            <ListPage
                :count="milestones ? itemCount : undefined"
                :total="milestones?.total"
                count-label="milestones"
            >
                <Deferred data="milestones">
                    <template #fallback>
                        <TableSkeleton />
                    </template>

                    <InfinitePagination
                        :initial="milestones"
                        :sort="sort"
                        :direction="direction"
                        v-model:count="itemCount"
                        v-slot="source"
                    >
                        <MilestoneListTable
                            :milestones="source.data"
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
