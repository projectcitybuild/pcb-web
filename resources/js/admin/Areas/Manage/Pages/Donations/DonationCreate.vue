<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import DonationForm from './Partials/DonationForm.vue'
</script>

<template>
    <ManageFormPage title="Create Donation" description="Record a contribution for bookkeeping and the donation bar.">
        <DonationForm method="post" url="/manage/donations" />
    </ManageFormPage>
</template>
