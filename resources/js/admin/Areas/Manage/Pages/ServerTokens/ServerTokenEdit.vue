<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import ServerTokenForm from './Partials/ServerTokenForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ServerTokens/ServerTokenEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Server Token" description="Update this API credential's name and access settings.">
        <ServerTokenForm :token="props.token" :servers="props.servers" method="put" :url="`/manage/server-tokens/${props.token.id}`" />
    </ManageFormPage>
</template>
