<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import AccountForm from './Partials/AccountForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Accounts/AccountCreate']>()
</script>

<template>
    <ManageFormPage title="Create Account" description="Create a website account that can sign in to Project City Build.">
        <AccountForm method="post" url="/manage/accounts" />
    </ManageFormPage>
</template>
