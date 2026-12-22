<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import WorldListTable from './Partials/WorldListTable.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SvgIcon from '../../../../Components/SvgIcon.vue'
import TableSkeleton from '../../../../Components/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../Composables/usePermissions'
import PageHeader from '../../../../Components/PageHeader.vue'
import LinkButton from '../../../../Components/LinkButton.vue'
import ListPage from '../../../../Components/ListPage.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Worlds/WorldList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Worlds"/>

    <div class="space-y-6">
    <PageHeader title="Worlds" description="Name the Minecraft worlds shown on player profiles.">
        <template #actions>
            <LinkButton v-if="can('web.manage.worlds.edit')" :href="Routes.manage.worlds.create" variant="primary">
                <SvgIcon :svg="Icons.plus" />
                Create World
            </LinkButton>
        </template>
    </PageHeader>

    <section>

        <ListPage
            :count="worlds ? itemCount : undefined"
            :total="worlds?.total"
            count-label="worlds"
        >
            <Deferred data="worlds">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="worlds"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <WorldListTable
                        :worlds="source.data"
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
