<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import ServerForm from './Partials/ServerForm.vue'
</script>

<template>
    <ManageFormPage title="Create Server" description="Register a server to receive webhooks and events.">
        <ServerForm method="post" url="/manage/servers" />
    </ManageFormPage>
</template>
