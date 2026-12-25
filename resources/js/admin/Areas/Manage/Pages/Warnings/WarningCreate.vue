<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WarningForm from './Partials/WarningForm.vue'
</script>

<template>
    <ManageFormPage title="Create Warning" description="Record an infraction against a Minecraft player.">
        <WarningForm method="post" url="/manage/warnings" />
    </ManageFormPage>
</template>
