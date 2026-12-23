<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import TrophyForm from './Partials/TrophyForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Trophies/TrophyEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Trophy" description="Correct the details of this trophy.">
        <TrophyForm :trophy="props.trophy" :events="props.events" method="put" :url="Routes.manage.trophies.update(props.trophy.id)" />
    </ManageFormPage>
</template>
