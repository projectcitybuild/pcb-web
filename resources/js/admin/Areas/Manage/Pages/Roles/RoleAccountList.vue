<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import RoleMemberListTable from './Partials/RoleMemberListTable.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Roles/RoleAccountList']>()

const itemCount = ref(0)
</script>

<template>
    <Head :title="'Members of ' + role.name"/>

    <div class="space-y-6">
    <PageHeader :title="'Members of ' + role.name" description="Review the accounts assigned to this role.">
    </PageHeader>

    <section>

        <ListPage
            :count="accounts ? itemCount : undefined"
            :total="accounts?.total"
            count-label="accounts"
        >
            <Deferred data="accounts">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="accounts"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <RoleMemberListTable
                        :accounts="source.data"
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
