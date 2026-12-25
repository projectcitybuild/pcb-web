<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import PlayerForm from './Partials/PlayerForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Players/PlayerEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Player" description="Update this Minecraft player's registered details.">
        <PlayerForm :player="props.player" method="put" :url="`/manage/players/${props.player.id}`" />
    </ManageFormPage>
</template>
