<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import Card from '../../../../Components/Card.vue'
import OutlinedButton from '../../../../Components/OutlinedButton.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import useToast from '../../../../Composables/useToast'
import { formatDateTime } from '../../../../Utilities/DateFormatter'
import ScheduledTaskCountdown from './Partials/ScheduledTaskCountdown.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/ScheduledTasks']>()
const toast = useToast()

const queueingTaskIds = ref<Set<string>>(new Set())
let refreshTimer: number | undefined

function setTaskQueueing(taskId: string, isQueueing: boolean): void {
    const taskIds = new Set(queueingTaskIds.value)

    if (isQueueing) {
        taskIds.add(taskId)
    } else {
        taskIds.delete(taskId)
    }

    queueingTaskIds.value = taskIds
}

/**
 * Success is announced by the flashed toast from the server; only failures need raising here.
 */
function queueTask(taskId: string): void {
    if (queueingTaskIds.value.has(taskId)) {
        return
    }

    setTaskQueueing(taskId, true)

    router.post(Routes.audit.backgroundJobs.queueTask(taskId), {}, {
        preserveScroll: true,
        onError: () => {
            toast.error('The task request was rejected. Please try again.')
        },
        onHttpException: () => {
            toast.error('The task could not be queued. Refresh the page and try again.')
        },
        onNetworkError: () => {
            toast.error('Could not reach the server. Check your connection and try again.')
        },
        onFinish: () => {
            setTaskQueueing(taskId, false)
        },
    })
}

/**
 * Countdowns tick locally; reloading keeps next-run times correct once a task comes due.
 */
function refreshTasks(): void {
    if (document.visibilityState !== 'visible') {
        return
    }

    router.reload({ only: ['generatedAt', 'scheduledTasks'] })
}

onMounted(() => {
    refreshTimer = window.setInterval(refreshTasks, 30_000)
    document.addEventListener('visibilitychange', refreshTasks)
})

onBeforeUnmount(() => {
    if (refreshTimer) {
        clearInterval(refreshTimer)
    }

    document.removeEventListener('visibilitychange', refreshTasks)
})
</script>

<template>
    <div class="space-y-6">
        <Head title="Scheduled Tasks" />

        <PageHeader title="Scheduled Tasks" description="Recurring tasks and when they next run." />

        <Card>
            <ul v-if="scheduledTasks.length > 0" class="divide-y divide-border">
                <li v-for="task in scheduledTasks" :key="task.id" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <h3 class="break-words text-sm font-medium text-foreground">{{ task.name }}</h3>
                        <p class="mt-1 break-words text-xs text-muted">{{ task.subtitle }}</p>
                        <p class="mt-1 text-sm text-muted">
                            {{ task.frequency }}
                            <code class="ml-1 rounded bg-surface-muted px-1.5 py-0.5 text-xs">{{ task.expression }}</code>
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            Next run <ScheduledTaskCountdown :seconds-until-next-run="task.secondsUntilNextRun" :measured-at="generatedAt" />
                            · {{ formatDateTime(task.nextRunAt) }} {{ task.timezone }}
                        </p>
                    </div>
                    <OutlinedButton
                        class="shrink-0 self-start sm:self-center"
                        variant="secondary"
                        size="sm"
                        :disabled="queueingTaskIds.has(task.id)"
                        :loading="queueingTaskIds.has(task.id)"
                        :aria-label="`Queue ${task.name} now`"
                        @click="queueTask(task.id)"
                    >
                        Queue now
                    </OutlinedButton>
                </li>
            </ul>
            <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                No scheduled tasks are configured.
            </p>
        </Card>
    </div>
</template>
