<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import ProductForm from './Partials/ProductForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Products/ProductCreate']>()
</script>

<template>
    <ManageFormPage title="Create Currency Pack" description="Sell in-game currency for real money.">
        <ProductForm method="post" :url="Routes.manage.products.list" />
    </ManageFormPage>
</template>
