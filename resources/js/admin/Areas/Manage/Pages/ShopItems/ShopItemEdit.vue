<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import ShopItemForm from './Partials/ShopItemForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ShopItems/ShopItemEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Item" description="Changes only apply to future purchases.">
        <ShopItemForm :item="item" :perks="perks" method="put" :url="Routes.manage.shopItems.update(item.id)" />
    </ManageFormPage>
</template>
