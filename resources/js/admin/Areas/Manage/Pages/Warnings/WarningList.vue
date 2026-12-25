<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import WarningListTable from './Partials/WarningListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Warnings/WarningList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Warnings"/>

    <div class="space-y-6">
    <PageHeader title="Warnings" description="Review player warnings and recorded infractions.">
        <template #actions>
            <LinkButton v-if="can('web.manage.warnings.edit')" :href="Routes.manage.warnings.create" variant="primary">
                <SvgIcon :svg="Icons.plus" />
                Create Warning
            </LinkButton>
        </template>
    </PageHeader>

    <section>

        <ListPage
            :count="warnings ? itemCount : undefined"
            :total="warnings?.total"
            count-label="warnings"
        >
            <Deferred data="warnings">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="warnings"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <WarningListTable
                        :warnings="source.data"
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
