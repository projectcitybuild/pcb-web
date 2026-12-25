<script setup lang="ts">
import CopyIconButton from '../../../../resources/js/admin/Components/Ui/CopyIconButton.vue'
</script>

<template>
    <div class="flex gap-8 px-8 pt-8">
        <CopyIconButton text="token" label="token" />
        <CopyIconButton :text="null" label="missing token" />
    </div>
</template>
