<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import CosmeticForm from './Partials/CosmeticForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Cosmetics/CosmeticCreate']>()
</script>

<template>
    <ManageFormPage title="Create Cosmetic" description="Design an effect that players can wear in-game." :framed="false" wide>
        <CosmeticForm :slots="slots" method="post" :url="Routes.manage.cosmetics.list" />
    </ManageFormPage>
</template>
