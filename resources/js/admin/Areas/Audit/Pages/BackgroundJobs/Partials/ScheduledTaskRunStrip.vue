<script setup lang="ts">
import { computed } from 'vue'
import { formatDateTime } from '../../../../../Utilities/DateFormatter'

type Run = AdminInertiaPageProps['audit/BackgroundJobs/ScheduledTasks']['scheduledTasks'][number]['recentRuns'][number]

/**
 * A task's most recent runs, oldest to newest, one block each. Failures are the critical red;
 * successes the context gray; a run in progress is an outline.
 */
const props = defineProps<{
    runs: Run[]
}>()

const summary = computed(() => {
    const counts = { succeeded: 0, failed: 0, running: 0 }
    props.runs.forEach(run => counts[run.status]++)

    return [
        `Last ${props.runs.length} ${props.runs.length === 1 ? 'run' : 'runs'}:`,
        `${counts.succeeded} succeeded`,
        `${counts.failed} failed`,
        counts.running > 0 ? `${counts.running} running` : null,
    ].filter(Boolean).join(' ')
})

function runTitle(run: Run): string {
    const outcome = { succeeded: 'Succeeded', failed: 'Failed', running: 'Running' }[run.status]
    const duration = run.durationMs === null
        ? ''
        : ` in ${run.durationMs < 1000 ? `${run.durationMs} ms` : `${(run.durationMs / 1000).toFixed(1)} s`}`

    return `${outcome}${duration} · ${formatDateTime(run.startedAt)}`
}
</script>

<template>
    <div>
        <p class="sr-only">{{ summary }}</p>
        <ol class="flex items-end gap-0.5" aria-hidden="true">
            <li
                v-for="run in runs"
                :key="run.id"
                class="w-2 rounded-xs"
                :class="{
                    'h-5 bg-chart-context': run.status === 'succeeded',
                    'h-5 bg-chart-critical': run.status === 'failed',
                    'h-5 border border-chart-context bg-surface': run.status === 'running',
                }"
                :title="runTitle(run)"
            />
        </ol>
    </div>
</template>
