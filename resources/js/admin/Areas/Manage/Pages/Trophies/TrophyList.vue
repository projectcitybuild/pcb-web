<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import TrophyListTable from './Partials/TrophyListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SvgIcon, { Icons } from '../../../../Components/SvgIcon.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import { computed, ref } from 'vue'
import usePermissions from '../../../../Composables/usePermissions'
import PageHeader from '../../../../Components/PageHeader.vue'
import ListPage from '../../../../Components/ListPage.vue'
import LinkButton from '../../../../Components/LinkButton.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Trophies/TrophyList']>()

const itemCount = ref(0)

const { can } = usePermissions()

const title = computed(() => props.event ? `Trophies for ${props.event.title}` : 'Trophies')
const query = { event_id: props.event?.id }
</script>

<template>
    <Head :title="title" />

    <div class="space-y-6">
        <PageHeader :title="title" description="Award trophies to accounts for their results in events.">
            <template #actions>
                <LinkButton v-if="event" :href="Routes.manage.trophies.list" variant="outline">
                    All Trophies
                </LinkButton>
                <LinkButton
                    v-if="can('web.manage.trophies.edit')"
                    :href="event ? Routes.manage.trophies.createForEvent(event.id) : Routes.manage.trophies.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Award Trophy
                </LinkButton>
            </template>
        </PageHeader>

        <section>
            <ListPage
                :count="trophies ? itemCount : undefined"
                :total="trophies?.total"
                count-label="trophies"
            >
                <Deferred data="trophies">
                    <template #fallback>
                        <TableSkeleton />
                    </template>

                    <InfinitePagination
                        :initial="trophies"
                        :query="query"
                        :sort="sort"
                        :direction="direction"
                        v-model:count="itemCount"
                        v-slot="source"
                    >
                        <TrophyListTable
                            :trophies="source.data"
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
