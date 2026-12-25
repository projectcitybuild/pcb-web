<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { Routes } from '@/admin/Navigation/Routes'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import RoleMemberListTable from '../Roles/Partials/RoleMemberListTable.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Badges/BadgeAccountList']>()

const itemCount = ref(0)
</script>

<template>
    <Head :title="'Accounts with ' + props.badge.display_name" />

    <div class="space-y-6">
        <PageHeader
            :title="'Accounts with ' + props.badge.display_name"
            description="Review the accounts assigned this badge."
        >
            <template #actions>
                <LinkButton :href="Routes.manage.badges.list" variant="outline">
                    Back to Badges
                </LinkButton>
            </template>
        </PageHeader>

        <section>
            <ListPage
                :count="props.accounts ? itemCount : undefined"
                :total="props.accounts?.total"
                count-label="accounts"
            >
                <Deferred data="accounts">
                    <template #fallback>
                        <TableSkeleton />
                    </template>

                    <InfinitePagination
                        :initial="props.accounts"
                        :sort="props.sort"
                        :direction="props.direction"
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
