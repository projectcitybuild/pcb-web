<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import TrophyForm from './Partials/TrophyForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Trophies/TrophyCreate']>()
</script>

<template>
    <ManageFormPage title="Award Trophy" description="Give an account a trophy for its result in an event.">
        <TrophyForm :events="props.events" :initial-account="props.account" :initial-event-id="props.event_id" method="post" :url="Routes.manage.trophies.list" />
    </ManageFormPage>
</template>
