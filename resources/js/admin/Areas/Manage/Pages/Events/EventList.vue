<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import EventListTable from './Partials/EventListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SvgIcon, { Icons } from '../../../../Components/SvgIcon.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import { ref } from 'vue'
import usePermissions from '../../../../Composables/usePermissions'
import PageHeader from '../../../../Components/PageHeader.vue'
import ListPage from '../../../../Components/ListPage.vue'
import LinkButton from '../../../../Components/LinkButton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Events/EventList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Events" />

    <div class="space-y-6">
        <PageHeader title="Events" description="Manage community events that trophies can be awarded for.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.events.edit')"
                    :href="Routes.manage.events.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Event
                </LinkButton>
            </template>
        </PageHeader>

        <section>
            <ListPage
                :count="events ? itemCount : undefined"
                :total="events?.total"
                count-label="events"
            >
                <Deferred data="events">
                    <template #fallback>
                        <TableSkeleton />
                    </template>

                    <InfinitePagination
                        :initial="events"
                        :sort="sort"
                        :direction="direction"
                        v-model:count="itemCount"
                        v-slot="source"
                    >
                        <EventListTable
                            :events="source.data"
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
