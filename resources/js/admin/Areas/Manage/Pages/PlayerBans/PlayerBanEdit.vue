<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BanForm from './Partials/PlayerBanForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/PlayerBans/PlayerBanEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Player Ban" description="Update this Minecraft player ban and its restrictions.">
        <BanForm :ban="props.ban" method="put" :url="`/manage/player-bans/${props.ban.id}`" />
    </ManageFormPage>
</template>
