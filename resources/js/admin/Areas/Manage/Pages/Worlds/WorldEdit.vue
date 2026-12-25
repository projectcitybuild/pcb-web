<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import WorldForm from './Partials/WorldForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Worlds/WorldEdit']>()
</script>

<template>
    <ManageFormPage title="Edit World" description="Update this world's display name or UUID.">
        <WorldForm :world="props.world" method="put" :url="`/manage/minecraft/worlds/${props.world.id}`" />
    </ManageFormPage>
</template>
