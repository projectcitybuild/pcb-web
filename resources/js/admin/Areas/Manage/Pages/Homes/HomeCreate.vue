<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import HomeForm from './Partials/HomeForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Homes/HomeCreate']>()
</script>

<template>
    <ManageFormPage title="Create Home" description="Register a saved location for a Minecraft player.">
        <HomeForm :worlds="props.worlds" method="post" url="/manage/homes" />
    </ManageFormPage>
</template>
