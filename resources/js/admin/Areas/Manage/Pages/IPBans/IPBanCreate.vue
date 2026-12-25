<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BanForm from './Partials/IPBanForm.vue'
</script>

<template>
    <ManageFormPage title="Create IP Ban" description="Restrict an IP address from connecting to the server; IP bans are unreliable and should be a last resort.">
        <BanForm method="post" url="/manage/ip-bans" />
    </ManageFormPage>
</template>
