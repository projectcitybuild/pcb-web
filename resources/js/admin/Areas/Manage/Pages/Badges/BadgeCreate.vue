<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BadgeForm from './Partials/BadgeForm.vue'
</script>

<template>
    <ManageFormPage title="Create Badge" description="Create a player accolade that can be displayed publicly.">
        <BadgeForm method="post" url="/manage/badges" />
    </ManageFormPage>
</template>
