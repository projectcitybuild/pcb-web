<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import AccountForm from './Partials/AccountForm.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Accounts/AccountEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Account" description="Update this website account and its sign-in details.">
        <AccountForm :account="props.account" method="put" :url="`/manage/accounts/${props.account.id}`" />
    </ManageFormPage>
</template>
