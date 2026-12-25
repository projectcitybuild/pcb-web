<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WarpForm from './Partials/WarpForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Warps/WarpEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Warp" description="Update this Minecraft teleport location.">
        <WarpForm :warp="props.warp" :worlds="props.worlds" method="put" :url="`/manage/minecraft/warps/${props.warp.id}`" />
    </ManageFormPage>
</template>
