<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import HomeForm from './Partials/HomeForm.vue'
</script>

<template>
    <ManageFormPage title="Create Home" description="Register a saved location for a Minecraft player.">
        <HomeForm method="post" url="/manage/homes" />
    </ManageFormPage>
</template>
