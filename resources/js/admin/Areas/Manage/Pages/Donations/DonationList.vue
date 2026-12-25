<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import DonationListTable from './Partials/DonationListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Donations/DonationList']>()

const itemCount = ref(0)
</script>

<template>
    <Head title="Manage Donations"/>

    <div class="space-y-6">
        <PageHeader title="Donations" description="Review and manage donation records.">
            <template #actions>
                <LinkButton :href="Routes.manage.donations.create" variant="primary">
                    <SvgIcon :svg="Icons.plus" />
                    Create Donation
                </LinkButton>
            </template>
        </PageHeader>

    <section>

        <ListPage
            :count="donations ? itemCount : undefined"
            :total="donations?.total"
            count-label="donations"
        >
            <Deferred data="donations">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="donations"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <DonationListTable
                        :donations="source.data"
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
