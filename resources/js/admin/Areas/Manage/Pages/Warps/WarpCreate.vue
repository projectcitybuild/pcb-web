<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WarpForm from './Partials/WarpForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Warps/WarpCreate']>()
</script>

<template>
    <ManageFormPage title="Create Warp" description="Register a location that Minecraft players can teleport to.">
        <WarpForm :worlds="props.worlds" method="post" url="/manage/minecraft/warps" />
    </ManageFormPage>
</template>
