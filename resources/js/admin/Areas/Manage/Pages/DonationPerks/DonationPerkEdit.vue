<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import DonationPerkForm from './Partials/DonationPerkForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/DonationPerks/DonationPerkEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Donation Perk" description="Update the account benefit and its status.">
        <DonationPerkForm :perk="props.perk" :tiers="props.tiers" method="put" :url="Routes.manage.donationPerks.update(props.perk.id)" />
    </ManageFormPage>
</template>
