<script setup lang="ts">
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import { Routes } from '@/admin/Navigation/Routes'
import CosmeticForm from './Partials/CosmeticForm.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Cosmetics/CosmeticEdit']>()
</script>

<template>
    <ManageFormPage title="Edit Cosmetic" description="Players keep the published look until you publish your changes." :framed="false" wide>
        <CosmeticForm :cosmetic="cosmetic" :slots="slots" method="put" :url="Routes.manage.cosmetics.update(cosmetic.id)" />
    </ManageFormPage>
</template>
