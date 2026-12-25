<script setup lang="ts">
import ToastItem from '../../../../resources/js/admin/Components/Ui/ToastItem.vue'

/** Long enough that no toast dismisses itself during a test. */
const duration = 600_000
const messages = {
    success: 'Badge saved.',
    error: 'Could not save the badge because another badge already has this name. Choose a different name.',
    info: 'The export has started.',
} as const
</script>

<template>
    <div class="grid w-[22rem] gap-2">
        <ToastItem v-for="(message, variant, index) in messages" :key="variant" :toast="{ id: index, variant, message, duration }" />
    </div>
</template>
