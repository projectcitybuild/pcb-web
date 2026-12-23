<script setup lang="ts">
import { computed } from 'vue'
import Badge from '../../../../../Components/Badge.vue'

const props = withDefaults(defineProps<{
    status: App.Domains.BackgroundJobs.Data.BackgroundJobRunStatus,
    /** Queued or running, but no longer making progress. */
    isStuck?: boolean,
    size?: 'sm' | 'md',
}>(), {
    isStuck: false,
    size: 'sm',
})

const variant = computed<'success' | 'danger' | 'warning' | 'info'>(() => {
    if (props.isStuck) {
        return 'danger'
    }

    switch (props.status) {
        case 'succeeded':
            return 'success'
        case 'failed':
            return 'danger'
        case 'running':
            return 'warning'
        case 'queued':
            return 'info'
    }
})

const label = computed(() => {
    if (props.isStuck) {
        return props.status === 'running' ? 'Stuck running' : 'Stuck queued'
    }

    return props.status === 'succeeded'
        ? 'Successful'
        : props.status.charAt(0).toUpperCase() + props.status.slice(1)
})
</script>

<template>
    <Badge dot :variant="variant" :size="size">{{ label }}</Badge>
</template>
