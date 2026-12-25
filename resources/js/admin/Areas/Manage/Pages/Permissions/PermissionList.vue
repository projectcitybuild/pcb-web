<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import PermissionListTable from './Partials/PermissionListTable.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Permissions/PermissionList']>()
</script>

<template>
    <Head title="Manage Permissions"/>

    <div class="space-y-6">
    <PageHeader title="Permissions" description="Review the permissions available to user roles." />

    <section>

        <ListPage :count="props.available_permissions.length" count-label="permissions">
            <PermissionListTable :permissions="props.available_permissions" />
        </ListPage>
    </section>
    </div>
</template>
