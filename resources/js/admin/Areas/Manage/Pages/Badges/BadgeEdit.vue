<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import BadgeForm from './Partials/BadgeForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Badges/BadgeEdit']>()

</script>

<template>
    <ManageFormPage title="Edit Badge" description="Update this player accolade and how it is displayed.">
        <BadgeForm :badge="props.badge" method="put" :url="`/manage/badges/${props.badge.id}`" />
    </ManageFormPage>
</template>
