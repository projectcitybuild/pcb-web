<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import Card from '../../../../Components/Card.vue'
import CopyIconButton from '../../../../Components/CopyIconButton.vue'
import DateTime from '../../../../Components/DateTime.vue'
import OutlinedButton from '../../../../Components/OutlinedButton.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import RelativeTime from '../../../../Components/RelativeTime.vue'
import Timeline from '../../../../Components/Timeline.vue'
import TimelineItem from '../../../../Components/TimelineItem.vue'
import useToast from '../../../../Composables/useToast'
import RunStatusBadge from './Partials/RunStatusBadge.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/Show']>()
const toast = useToast()
const isRetrying = ref(false)
let refreshTimer: number | undefined

const shortJobName = computed(() => props.run.job_name.split('\\').pop() ?? props.run.job_name)
const isInProgress = computed(() => props.run.status === 'queued' || props.run.status === 'running')
const jobRunsUrl = computed(() => `${Routes.audit.backgroundJobs.runs}?${new URLSearchParams({ job: props.run.job_name })}`)
const queueRunsUrl = computed(() => `${Routes.audit.backgroundJobs.runs}?${new URLSearchParams({ queue: props.run.queue ?? 'default' })}`)

const waitMilliseconds = computed(() => {
    if (!props.run.queued_at || !props.run.started_at) {
        return null
    }

    return Math.max(0, new Date(props.run.started_at).getTime() - new Date(props.run.queued_at).getTime())
})

const attemptsLabel = computed(() => props.run.max_attempts === null
    ? `${props.run.attempts}`
    : `${props.run.attempts} of ${props.run.max_attempts}`)

function durationLabel(milliseconds: number | null): string {
    if (milliseconds === null) {
        return 'unknown time'
    }

    if (milliseconds < 1000) {
        return `${milliseconds} ms`
    }

    if (milliseconds < 60_000) {
        return `${(milliseconds / 1000).toFixed(1)} s`
    }

    return `${Math.floor(milliseconds / 60_000)} min ${Math.round((milliseconds % 60_000) / 1000)} s`
}

function retryFailedJob(): void {
    if (isRetrying.value) {
        return
    }

    isRetrying.value = true
    router.post(Routes.audit.backgroundJobs.retry(props.run.id), {}, {
        preserveScroll: true,
        onHttpException: () => {
            toast.error('This run could not be requeued. It may already have been retried; refresh to check.')
        },
        onNetworkError: () => {
            toast.error('Could not reach the server. Check your connection and try again.')
        },
        onFinish: () => {
            isRetrying.value = false
        },
    })
}

/**
 * Follow a run that is still queued or running until it settles.
 */
function refreshInProgressRun(): void {
    if (!isInProgress.value || document.visibilityState !== 'visible') {
        return
    }

    router.reload({ only: ['run', 'can_retry', 'recent_runs'] })
}

onMounted(() => {
    refreshTimer = window.setInterval(refreshInProgressRun, 5_000)
})

onBeforeUnmount(() => {
    if (refreshTimer) {
        clearInterval(refreshTimer)
    }
})
</script>

<template>
    <div class="space-y-6">
        <Head :title="`Background Job: ${shortJobName}`" />

        <PageHeader :title="shortJobName" :description="run.job_name">
            <template #actions>
                <div class="flex flex-wrap gap-2">
                    <OutlinedButton
                        v-if="can_retry"
                        variant="primary"
                        :disabled="isRetrying"
                        :loading="isRetrying"
                        @click="retryFailedJob"
                    >
                        Retry run
                    </OutlinedButton>
                    <Link
                        prefetch
                        :href="back_link.url"
                        class="inline-flex min-h-10 items-center rounded-md border border-border-strong px-3 text-sm font-medium text-foreground hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        {{ back_link.label }}
                    </Link>
                </div>
            </template>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                <Card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-foreground">Lifecycle</h2>
                        <p v-if="isInProgress" class="text-xs text-muted" role="status">Updating every 5 seconds</p>
                    </div>

                    <Timeline>
                        <TimelineItem>
                            <p class="text-sm font-medium text-foreground">Queued</p>
                            <p class="mt-0.5 text-sm text-muted"><DateTime :value="run.queued_at" fallback="Not recorded" /></p>
                        </TimelineItem>

                        <TimelineItem>
                            <template v-if="run.started_at">
                                <p class="text-sm font-medium text-foreground">
                                    {{ run.attempts > 1 ? `Attempt ${run.attempts} started` : 'Started' }}
                                </p>
                                <p class="mt-0.5 text-sm text-muted">
                                    <DateTime :value="run.started_at" />
                                    <template v-if="waitMilliseconds !== null">
                                        · waited {{ durationLabel(waitMilliseconds) }} in the queue
                                    </template>
                                </p>
                            </template>
                            <template v-else>
                                <p class="text-sm font-medium text-foreground">Not started</p>
                                <p class="mt-0.5 text-sm" :class="run.is_stuck ? 'text-danger' : 'text-muted'">
                                    {{ run.is_stuck ? 'No worker has picked this run up. Check that a worker serves this queue.' : 'Waiting for a worker.' }}
                                </p>
                            </template>
                        </TimelineItem>

                        <TimelineItem>
                            <template v-if="run.status === 'succeeded'">
                                <p class="text-sm font-medium text-success">Succeeded</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    <DateTime :value="run.completed_at" /> · ran for {{ durationLabel(run.duration_ms) }}
                                </p>
                            </template>
                            <template v-else-if="run.status === 'failed'">
                                <p class="text-sm font-medium text-danger">Failed</p>
                                <p class="mt-0.5 text-sm text-muted">
                                    <DateTime :value="run.completed_at" /> · ran for {{ durationLabel(run.duration_ms) }}
                                    · gave up after {{ run.attempts === 1 ? '1 attempt' : `${run.attempts} attempts` }}
                                </p>
                                <p v-if="run.exception_class" class="mt-2 break-all font-mono text-xs text-foreground">{{ run.exception_class }}</p>
                                <p class="mt-1 text-sm text-muted">{{ run.error_message ?? 'The job failed.' }}</p>
                            </template>
                            <template v-else-if="run.status === 'running'">
                                <p class="text-sm font-medium text-foreground">Running</p>
                                <p class="mt-0.5 text-sm" :class="run.is_stuck ? 'text-danger' : 'text-muted'">
                                    {{ run.is_stuck
                                        ? 'This run has stopped reporting progress. Its worker may have been stopped mid-run.'
                                        : 'In progress.' }}
                                </p>
                            </template>
                            <template v-else>
                                <p class="text-sm font-medium text-muted">Not finished</p>
                            </template>
                        </TimelineItem>
                    </Timeline>
                </Card>

                <Card v-if="Object.keys(run.metadata).length > 0" class="space-y-3">
                    <h2 class="text-base font-semibold text-foreground">Metadata</h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div v-for="(value, key) in run.metadata" :key="key" class="rounded-lg bg-surface-muted p-3">
                            <dt class="text-xs text-muted">{{ key }}</dt>
                            <dd class="mt-1 break-all text-sm font-medium text-foreground">{{ value }}</dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <div class="space-y-4">
                <Card class="space-y-4">
                    <h2 class="text-base font-semibold text-foreground">Details</h2>
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Status</dt>
                            <dd><RunStatusBadge :status="run.status" :is-stuck="run.is_stuck" size="md" /></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Queue</dt>
                            <dd>
                                <Link
                                    prefetch
                                    :href="queueRunsUrl"
                                    class="font-medium text-foreground hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                >
                                    {{ run.queue_label }}
                                </Link>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">Attempts</dt>
                            <dd class="font-medium tabular-nums text-foreground">{{ attemptsLabel }}</dd>
                        </div>
                        <div class="space-y-1">
                            <dt class="text-muted">Tracking ID</dt>
                            <dd class="flex items-center justify-between gap-2">
                                <span class="min-w-0 break-all font-mono text-xs text-foreground">{{ run.id }}</span>
                                <CopyIconButton :text="run.id" label="tracking ID" />
                            </dd>
                        </div>
                    </dl>
                </Card>

                <Card class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-foreground">Recent runs of this job</h2>
                        <Link
                            prefetch
                            :href="jobRunsUrl"
                            class="text-sm font-medium text-primary hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                        >
                            View all
                        </Link>
                    </div>
                    <ul v-if="recent_runs.length > 0" class="-mx-2 divide-y divide-border">
                        <li v-for="recentRun in recent_runs" :key="recentRun.id">
                            <Link
                                prefetch
                                :href="Routes.audit.backgroundJobs.show(recentRun.id)"
                                class="flex items-center justify-between gap-3 rounded-md px-2 py-2 hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                            >
                                <RunStatusBadge :status="recentRun.status" :is-stuck="recentRun.is_stuck" />
                                <span class="flex items-center gap-3 text-xs text-muted">
                                    <span v-if="recentRun.duration_ms !== null" class="tabular-nums">{{ durationLabel(recentRun.duration_ms) }}</span>
                                    <RelativeTime :value="recentRun.queued_at ?? recentRun.created_at" />
                                </span>
                            </Link>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted">This is the only recorded run of this job.</p>
                </Card>
            </div>
        </div>
    </div>
</template>
