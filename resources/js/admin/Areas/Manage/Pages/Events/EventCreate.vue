<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import EventForm from './Partials/EventForm.vue'
</script>

<template>
    <ManageFormPage title="Create Event" description="Add a community event that trophies can be awarded for.">
        <EventForm method="post" :url="Routes.manage.events.list" />
    </ManageFormPage>
</template>
