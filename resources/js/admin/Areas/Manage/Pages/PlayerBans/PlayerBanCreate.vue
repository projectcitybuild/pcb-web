<script setup lang="ts">
import { InertiaForm } from '@inertiajs/vue3'
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BanForm from './Partials/PlayerBanForm.vue'
</script>

<template>
    <ManageFormPage title="Create Player Ban" description="Prevent a Minecraft player UUID from connecting to the server.">
        <BanForm method="post" url="/manage/player-bans" />
    </ManageFormPage>
</template>
