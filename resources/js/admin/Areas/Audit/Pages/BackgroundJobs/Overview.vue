<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import Card from '../../../../Components/Card.vue'
import LineGraph from '../../../../Components/LineGraph.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import { formatRelative } from '../../../../Utilities/DateFormatter'
import DateTime from '../../../../Components/DateTime.vue'
import RelativeTime from '../../../../Components/RelativeTime.vue'
import RunStatusBadge from './Partials/RunStatusBadge.vue'

type ChartSeries = {
    key: string
    label: string
    color: 'success' | 'danger'
    values: Array<{ timestamp: string; value: number }>
    hideWhenEmpty?: boolean
}

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/Overview']>()

const selectedRange = ref(props.range)
const selectedQueue = ref('all')
const isRefreshing = ref(false)
const refreshError = ref(false)
let refreshTimer: number | undefined

const rangeOptions = [
    { value: '1h', label: 'Last hour' },
    { value: '24h', label: 'Last 24 hours' },
    { value: '7d', label: 'Last 7 days' },
    { value: '30d', label: 'Last 30 days' },
] as const

const chartBuckets = computed(() => {
    if (selectedQueue.value === 'all') {
        return props.dashboard.buckets
    }

    const queueBuckets = props.dashboard.queueBuckets.find((item) => item.queue === selectedQueue.value)?.buckets

    return props.dashboard.buckets.map((bucket, index) => ({
        timestamp: bucket.timestamp,
        succeeded: queueBuckets?.[index]?.succeeded ?? 0,
        failed: queueBuckets?.[index]?.failed ?? 0,
    }))
})
const chartQueueLabel = computed(() => selectedQueue.value === 'all'
    ? 'All queues'
    : props.dashboard.queueBreakdown.find((item) => item.queue === selectedQueue.value)?.label ?? selectedQueue.value)
const chartSeries = computed<ChartSeries[]>(() => [
    {
        key: 'succeeded',
        label: 'Successful',
        color: 'success',
        values: chartBuckets.value.map((bucket) => ({ timestamp: bucket.timestamp, value: bucket.succeeded })),
    },
    {
        key: 'failed',
        label: 'Failed',
        color: 'danger',
        values: chartBuckets.value.map((bucket) => ({ timestamp: bucket.timestamp, value: bucket.failed })),
        hideWhenEmpty: true,
    },
])
const maximumQueueCount = computed(() => Math.max(1, ...props.dashboard.queueBreakdown.map(item => item.count)))
const stuckRunsUrl = computed(() => `${Routes.audit.backgroundJobs.runs}?status=stuck`)
const retryableRunsUrl = computed(() => `${Routes.audit.backgroundJobs.runs}?status=retryable`)

function jobName(name: string): string {
    return name.split('\\').pop() ?? name
}

function durationLabel(milliseconds: number | null): string {
    if (milliseconds === null) {
        return '—'
    }

    return milliseconds < 1000
        ? `${milliseconds} ms`
        : `${(milliseconds / 1000).toFixed(1)} s`
}

function pendingAge(timestamp: string | null): string {
    if (!timestamp) {
        return 'None'
    }

    return formatRelative(timestamp) ?? 'Unknown'
}

function changeRange(): void {
    router.get(Routes.audit.backgroundJobs.overview, { range: selectedRange.value }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function refreshDashboard(): void {
    if (document.visibilityState !== 'visible' || isRefreshing.value) {
        return
    }

    isRefreshing.value = true

    router.reload({
        only: ['dashboard'],
        onSuccess: () => {
            refreshError.value = false
        },
        onError: () => {
            refreshError.value = true
        },
        onHttpException: () => {
            refreshError.value = true
        },
        onNetworkError: () => {
            refreshError.value = true
        },
        onFinish: () => {
            isRefreshing.value = false
        },
    })
}

onMounted(() => {
    refreshTimer = window.setInterval(refreshDashboard, 15_000)
    document.addEventListener('visibilitychange', refreshDashboard)
})

onBeforeUnmount(() => {
    if (refreshTimer) {
        clearInterval(refreshTimer)
    }

    document.removeEventListener('visibilitychange', refreshDashboard)
})
</script>

<template>
    <div class="space-y-6">
        <Head title="Background Jobs Overview" />

        <PageHeader title="Overview" description="Background job throughput and queue health.">
            <template #actions>
                <label class="flex items-center gap-2 text-sm font-medium text-foreground">
                    <span class="sr-only">Time range</span>
                    <select
                        v-model="selectedRange"
                        aria-label="Time range"
                        class="min-h-10 rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                        @change="changeRange"
                    >
                        <option v-for="option in rangeOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </label>
            </template>
        </PageHeader>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted" role="status" aria-live="polite">
            <span v-if="refreshError" class="text-danger">Refresh failed. Showing the last successful update.</span>
            <span v-else>{{ isRefreshing ? 'Refreshing metrics…' : 'Updates every 15 seconds while this page is visible.' }}</span>
            <span>Last updated <DateTime :value="dashboard.generatedAt" /></span>
        </div>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Job summary">
            <Card>
                <p class="text-sm text-muted">Completed jobs</p>
                <p class="mt-2 text-2xl font-semibold text-foreground">{{ dashboard.summary.succeeded.toLocaleString() }}</p>
                <p class="mt-1 text-xs text-muted">Successful runs in this range</p>
            </Card>
            <Card>
                <p class="text-sm text-muted">Success rate</p>
                <p class="mt-2 text-2xl font-semibold text-foreground">
                    {{ dashboard.summary.successRate === null ? '—' : `${dashboard.summary.successRate}%` }}
                </p>
                <p class="mt-1 text-xs text-muted">Of completed and failed runs</p>
            </Card>
            <Card>
                <p class="text-sm text-muted">Failed jobs</p>
                <p class="mt-2 text-2xl font-semibold text-foreground">{{ dashboard.summary.failed.toLocaleString() }}</p>
                <p class="mt-1 text-xs text-muted">Runs that ended unsuccessfully</p>
            </Card>
            <Card>
                <p class="text-sm text-muted">Average processing duration</p>
                <p class="mt-2 text-2xl font-semibold text-foreground">{{ durationLabel(dashboard.summary.averageDurationMs) }}</p>
                <p class="mt-1 text-xs text-muted">Across terminal runs in this range</p>
            </Card>
        </section>

        <Card class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Job throughput</h2>
                    <p class="mt-1 text-sm text-muted">Jobs completed per time bucket.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex items-center gap-2 text-sm font-medium text-foreground">
                        <span>Queue</span>
                        <select
                            v-model="selectedQueue"
                            aria-label="Filter graph by queue"
                            class="min-h-10 rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                        >
                            <option value="all">All queues</option>
                            <option v-for="queue in dashboard.queueBreakdown" :key="queue.queue" :value="queue.queue">
                                {{ queue.label }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>

            <div v-if="isRefreshing" class="h-1 overflow-hidden rounded bg-surface-muted" aria-hidden="true">
                <div class="h-full w-1/3 animate-pulse rounded bg-primary" />
            </div>

            <LineGraph
                :series="chartSeries"
                :label="`Line chart of successful and failed jobs over time for ${chartQueueLabel}`"
            />
        </Card>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Completed jobs by queue</h2>
                    <p class="mt-1 text-sm text-muted">Successful and failed runs in the selected range.</p>
                </div>
                <ul class="space-y-4">
                    <li v-for="item in dashboard.queueBreakdown" :key="item.queue" class="space-y-1.5">
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <span class="text-foreground">{{ item.label }}</span>
                            <span class="font-medium tabular-nums text-foreground">{{ item.count.toLocaleString() }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-surface-muted">
                            <div
                                class="h-full rounded-full bg-primary transition-[width]"
                                :style="{ width: `${(item.count / maximumQueueCount) * 100}%` }"
                            />
                        </div>
                    </li>
                </ul>
            </Card>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Queue health</h2>
                    <p class="mt-1 text-sm text-muted">Lifecycle-tracked counts using the {{ dashboard.queueHealth.driver }} queue driver.</p>
                </div>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-lg bg-surface-muted p-3">
                        <dt class="text-sm text-muted">Pending</dt>
                        <dd class="mt-1 text-xl font-semibold tabular-nums text-foreground">{{ dashboard.queueHealth.pending.toLocaleString() }}</dd>
                    </div>
                    <div class="rounded-lg bg-surface-muted p-3">
                        <dt class="text-sm text-muted">Running</dt>
                        <dd class="mt-1 text-xl font-semibold tabular-nums text-foreground">{{ dashboard.queueHealth.running.toLocaleString() }}</dd>
                    </div>
                    <div
                        class="relative rounded-lg p-3 focus-within:ring-2 focus-within:ring-focus hover:bg-surface-hover"
                        :class="dashboard.queueHealth.stuck > 0 ? 'bg-danger-soft' : 'bg-surface-muted'"
                    >
                        <dt class="text-sm text-muted">Stuck</dt>
                        <dd
                            class="mt-1 text-xl font-semibold tabular-nums"
                            :class="dashboard.queueHealth.stuck > 0 ? 'text-danger' : 'text-foreground'"
                        >
                            <Link
                                prefetch
                                :href="stuckRunsUrl"
                                class="after:absolute after:inset-0 focus-visible:outline-hidden"
                            >
                                {{ dashboard.queueHealth.stuck.toLocaleString() }}
                            </Link>
                        </dd>
                    </div>
                    <div
                        class="relative rounded-lg p-3 focus-within:ring-2 focus-within:ring-focus hover:bg-surface-hover"
                        :class="dashboard.queueHealth.failed > 0 ? 'bg-danger-soft' : 'bg-surface-muted'"
                    >
                        <dt class="text-sm text-muted">Failed, awaiting retry</dt>
                        <dd
                            class="mt-1 text-xl font-semibold tabular-nums"
                            :class="dashboard.queueHealth.failed > 0 ? 'text-danger' : 'text-foreground'"
                        >
                            <Link
                                prefetch
                                :href="retryableRunsUrl"
                                class="after:absolute after:inset-0 focus-visible:outline-hidden"
                            >
                                {{ dashboard.queueHealth.failed.toLocaleString() }}
                            </Link>
                        </dd>
                    </div>
                    <div class="rounded-lg bg-surface-muted p-3 sm:col-span-2">
                        <dt class="text-sm text-muted">Oldest pending job queued</dt>
                        <dd class="mt-1 text-sm font-semibold text-foreground">{{ pendingAge(dashboard.queueHealth.oldestPendingAt) }}</dd>
                    </div>
                </dl>
                <p class="text-xs text-muted">
                    Figures reflect recorded lifecycle state, not an independent backend queue inspection.
                    Runs count as stuck after {{ dashboard.queueHealth.stuckRunningAfterMinutes }} minutes running
                    or {{ dashboard.queueHealth.stuckQueuedAfterMinutes }} minutes waiting without progress.
                </p>
            </Card>
        </div>

        <Card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Recent activity</h2>
                    <p class="mt-1 text-sm text-muted">Latest tracked job runs.</p>
                </div>
                <Link
                    prefetch
                    :href="Routes.audit.backgroundJobs.runs"
                    class="text-sm font-medium text-primary hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    View all runs
                </Link>
            </div>

            <ul v-if="dashboard.recentRuns.length > 0" class="divide-y divide-border">
                <li v-for="run in dashboard.recentRuns" :key="run.id">
                    <Link
                        prefetch
                        :href="Routes.audit.backgroundJobs.show(run.id)"
                        class="flex flex-wrap items-center justify-between gap-3 py-3 hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-foreground">{{ jobName(run.job_name) }}</span>
                            <span class="mt-1 block text-xs text-muted">{{ run.queue_label }}</span>
                        </span>
                        <span class="flex items-center gap-3">
                            <RunStatusBadge :status="run.status" :is-stuck="run.is_stuck" />
                            <span class="text-xs tabular-nums text-muted">{{ durationLabel(run.duration_ms) }}</span>
                            <RelativeTime :value="run.queued_at ?? run.created_at" class="min-w-24 text-right text-xs text-muted" />
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                No tracked jobs have been queued yet.
            </p>
        </Card>
    </div>
</template>
