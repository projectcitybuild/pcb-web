<script setup lang="ts">
import Pill from '@/admin/Components/Ui/Pill.vue'

interface Props {
    status: string,
}

defineProps<Props>()

const labels: Record<string, string> = {
    queued: 'Pending',
    processing: 'Processing',
    completed: 'Completed',
    failed: 'Failed',
}

const variants: Record<string, 'warning' | 'info' | 'success' | 'danger'> = {
    queued: 'warning',
    processing: 'info',
    completed: 'success',
    failed: 'danger',
}
</script>

<template>
    <Pill dot :variant="variants[status] ?? 'default'" class="whitespace-nowrap">
        {{ labels[status] ?? status }}
    </Pill>
</template>
