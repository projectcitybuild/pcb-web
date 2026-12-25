<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import ProductForm from './Partials/ProductForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Products/ProductEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Currency Pack" description="Changes only apply to future purchases.">
        <ProductForm :product="product" method="put" :url="Routes.manage.products.update(product.id)" />
    </ManageFormPage>
</template>
