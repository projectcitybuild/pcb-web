<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import WarpListTable from './Partials/WarpListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Warps/WarpList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Warps"/>

    <div class="space-y-6">
    <PageHeader title="Warps" description="Manage teleport locations available to Minecraft players.">
        <template #actions>
            <LinkButton v-if="can('web.manage.warps.edit')" :href="Routes.manage.warps.create" variant="primary">
                <SvgIcon :svg="Icons.plus" />
                Create Warp
            </LinkButton>
        </template>
    </PageHeader>

    <section>

        <ListPage
            :count="warps ? itemCount : undefined"
            :total="warps?.total"
            count-label="warps"
        >
            <Deferred data="warps">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="warps"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <WarpListTable
                        :warps="source.data"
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
