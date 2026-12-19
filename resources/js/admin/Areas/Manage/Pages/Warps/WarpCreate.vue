<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import WarpForm from './Partials/WarpForm.vue'
</script>

<template>
    <ManageFormPage title="Create Warp" description="Register a location that Minecraft players can teleport to.">
        <WarpForm method="post" url="/manage/minecraft/warps" />
    </ManageFormPage>
</template>
