<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Head } from '@inertiajs/vue3'
import ServerListTable from './Partials/ServerListTable.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import { useServerListSorting } from '@/admin/Composables/useTableSorting'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Servers/ServerList']>()
const onSort = useServerListSorting(() => ({ sort: props.sort, direction: props.direction }))

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Servers"/>

    <div class="space-y-6">
    <PageHeader title="Servers" description="Manage registered Minecraft servers and their integrations.">
        <template #actions>
            <LinkButton
                v-if="can('web.manage.servers.edit')"
                :href="Routes.manage.servers.create"
                variant="primary"
            >
                <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                Create Server
            </LinkButton>
        </template>
    </PageHeader>

    <section>
        <ListPage :count="props.servers.length" count-label="servers">
            <ServerListTable
                :servers="props.servers"
                :sort="props.sort"
                :direction="props.direction"
                :on-sort="onSort"
            />
        </ListPage>
    </section>
    </div>
</template>
