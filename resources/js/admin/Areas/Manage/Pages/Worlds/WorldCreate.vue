<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WorldForm from './Partials/WorldForm.vue'
</script>

<template>
    <ManageFormPage title="Create World" description="Give a display name to a world on the Minecraft server.">
        <WorldForm method="post" url="/manage/minecraft/worlds" />
    </ManageFormPage>
</template>
