<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import ServerTokenForm from './Partials/ServerTokenForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ServerTokens/ServerTokenCreate']>()
</script>

<template>
    <ManageFormPage title="Create Server Token" description="Create an API credential for a trusted first-party application.">
        <ServerTokenForm :servers="props.servers" method="post" url="/manage/server-tokens" />
    </ManageFormPage>
</template>
