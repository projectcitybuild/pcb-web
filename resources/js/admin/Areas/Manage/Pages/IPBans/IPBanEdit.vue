<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BanForm from './Partials/IPBanForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/IPBans/IPBanEdit']>()
</script>

<template>
    <ManageFormPage title="Edit IP Ban" description="Update this IP address restriction; IP bans are unreliable and should be a last resort.">
        <BanForm :ban="props.ban" method="put" :url="`/manage/ip-bans/${props.ban.id}`" />
    </ManageFormPage>
</template>
