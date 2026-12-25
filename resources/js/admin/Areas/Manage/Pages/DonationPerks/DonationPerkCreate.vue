<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import DonationPerkForm from './Partials/DonationPerkForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/DonationPerks/DonationPerkCreate']>()
</script>

<template>
    <ManageFormPage title="Create Donation Perk" description="Grant a donation benefit to an account.">
        <DonationPerkForm :tiers="props.tiers" method="post" :url="Routes.manage.donationPerks.list" />
    </ManageFormPage>
</template>
