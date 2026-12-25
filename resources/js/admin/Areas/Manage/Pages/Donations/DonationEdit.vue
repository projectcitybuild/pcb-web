<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import DonationForm from './Partials/DonationForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Donations/DonationEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Donation" description="Update this contribution record and its donation-bar amount.">
        <DonationForm :donation="props.donation" method="put" :url="`/manage/donations/${props.donation.id}`" />
    </ManageFormPage>
</template>
