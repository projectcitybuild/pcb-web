<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import ShopItemForm from './Partials/ShopItemForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ShopItems/ShopItemCreate']>()
</script>

<template>
    <ManageFormPage title="Create Item" description="Sell one or more perks for in-game currency.">
        <ShopItemForm :perks="perks" method="post" :url="Routes.manage.shopItems.list" />
    </ManageFormPage>
</template>
