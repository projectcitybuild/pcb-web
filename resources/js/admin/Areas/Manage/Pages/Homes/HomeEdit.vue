<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import HomeForm from './Partials/HomeForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Homes/HomeEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Home" description="Update this saved Minecraft player location.">
        <HomeForm :home="props.home" :worlds="props.worlds" method="put" :url="`/manage/homes/${props.home.id}`" />
    </ManageFormPage>
</template>
