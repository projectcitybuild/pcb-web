<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import EventForm from './Partials/EventForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Events/EventEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Event" description="Update the details of this event.">
        <EventForm :event="props.event" method="put" :url="Routes.manage.events.update(props.event.id)" />
    </ManageFormPage>
</template>
