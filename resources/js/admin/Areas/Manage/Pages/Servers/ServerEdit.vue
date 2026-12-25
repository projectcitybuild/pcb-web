<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import ServerForm from './Partials/ServerForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Servers/ServerEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Server" description="Update this server's registration and integration settings.">
        <ServerForm :server="props.server" method="put" :url="`/manage/servers/${props.server.id}`" />
    </ManageFormPage>
</template>
