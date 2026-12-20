<script setup lang="ts">
import { computed } from 'vue'
import Badge from '../../../../../Components/Badge.vue'

type ScheduledTask = AdminInertiaPageProps['audit/BackgroundJobs/ScheduledTasks']['scheduledTasks'][number]

/**
 * The one thing worth knowing about a task's state, if anything: a miss, a failure, or a run in progress.
 */
const props = defineProps<{
    task: ScheduledTask
}>()

const status = computed<{ label: string; variant: 'danger' | 'warning' | 'info'; title: string } | null>(() => {
    const lastRun = props.task.recentRuns[props.task.recentRuns.length - 1]

    if (props.task.missed) {
        return {
            label: 'Missed',
            variant: 'warning',
            title: 'It did not run, and was not skipped, when it was last due. Check that the scheduler is running.',
        }
    }

    if (lastRun?.status === 'failed') {
        const reason = [
            lastRun.exitCode !== null && lastRun.exitCode !== 0 ? `exit code ${lastRun.exitCode}` : null,
            lastRun.exceptionClass,
        ].filter(Boolean).join(', ')

        return { label: 'Last run failed', variant: 'danger', title: reason === '' ? 'The last run failed.' : `The last run failed: ${reason}.` }
    }

    if (lastRun?.status === 'running') {
        return { label: 'Running', variant: 'info', title: 'A run is in progress.' }
    }

    return null
})
</script>

<template>
    <Badge v-if="status" :variant="status.variant" size="sm" dot :title="status.title">{{ status.label }}</Badge>
    <span v-else-if="!task.expectedToRun" class="text-xs text-subtle">Not scheduled in this environment</span>
</template>
