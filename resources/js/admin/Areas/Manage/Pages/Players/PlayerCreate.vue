<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import PlayerForm from './Partials/PlayerForm.vue'
</script>

<template>
    <ManageFormPage title="Create Player" description="Register a Minecraft UUID that has connected to the server.">
        <PlayerForm method="post" url="/manage/players" />
    </ManageFormPage>
</template>
