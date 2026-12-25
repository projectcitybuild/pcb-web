<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head } from '@inertiajs/vue3'
import IPBanListTable from './Partials/IPBanListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { ref } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/IPBans/IPBanList']>()

const itemCount = ref(0)

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage IP Bans"/>

    <div class="space-y-6">
    <PageHeader title="IP Bans" description="Manage restrictions on player IP addresses.">
        <template #actions>
            <LinkButton v-if="can('web.manage.ip_bans.edit')" :href="Routes.manage.ipBans.create" variant="primary">
                <SvgIcon :svg="Icons.plus" />
                Create Ban
            </LinkButton>
        </template>
    </PageHeader>

    <section>
        <ListPage
            :count="bans ? itemCount : undefined"
            :total="bans?.total"
            count-label="bans"
        >
            <Deferred data="bans">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="bans"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <IPBanListTable
                        :bans="source.data"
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
