<script setup lang="ts">
import { onMounted, ref } from 'vue'
import ConfirmDialog from '../../../../resources/js/admin/Components/Ui/ConfirmDialog.vue'

defineProps<{ confirmVariant: 'primary' | 'danger' }>()

const dialog = ref<InstanceType<typeof ConfirmDialog>>()

onMounted(() => dialog.value?.open())
</script>

<template>
    <ConfirmDialog
        ref="dialog"
        title="Delete this badge?"
        message="12 players lose the badge. You cannot undo this."
        confirm-title="Delete badge"
        :confirm-variant="confirmVariant"
        :on-confirm="() => undefined"
    />
</template>
