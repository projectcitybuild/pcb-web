<script setup lang="ts">
import ManageFormPage from '../../../../Components/ManageFormPage.vue'
import { Routes } from '../../../../Navigation/Routes'
import ProductForm from './Partials/ProductForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Products/ProductCreate']>()
</script>

<template>
    <ManageFormPage title="Create Product" description="Sell one or more perks in the shop.">
        <ProductForm :perks="perks" method="post" :url="Routes.manage.products.list" />
    </ManageFormPage>
</template>
