<script setup lang="ts">
import { ref } from 'vue'
import AccountPicker from '../../../../resources/js/admin/Components/Forms/AccountPicker.vue'

const account = ref<App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null>(null)
</script>

<template>
    <div class="min-h-44">
        <AccountPicker id="account" v-model="account" search-url="/visual-test-accounts" />
    </div>
</template>
