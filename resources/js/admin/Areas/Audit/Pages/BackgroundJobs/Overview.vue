<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import Card from '../../../../Components/Card.vue'
import DateTime from '../../../../Components/DateTime.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import RelativeTime from '../../../../Components/RelativeTime.vue'
import StackedColumnGraph from '../../../../Components/StackedColumnGraph.vue'
import Table from '../../../../Components/Table.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import TableCell from '../../../../Components/TableCell.vue'
import TableHead from '../../../../Components/TableHead.vue'
import TableRow from '../../../../Components/TableRow.vue'
import HealthBanner from './Partials/HealthBanner.vue'
import StatTile from './Partials/StatTile.vue'

type Comparison = { change: string | null; direction: 'up' | 'down' | 'flat' }

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/Overview']>()

const selectedRange = ref(props.range)
const selectedQueue = ref(props.queue ?? 'all')
const isRefreshing = ref(false)
const refreshError = ref(false)
let refreshTimer: number | undefined

const rangeOptions = [
    { value: '1h', label: 'Last hour', comparison: 'vs previous hour' },
    { value: '24h', label: 'Last 24 hours', comparison: 'vs previous 24 hours' },
    { value: '7d', label: 'Last 7 days', comparison: 'vs previous 7 days' },
    { value: '30d', label: 'Last 30 days', comparison: 'vs previous 30 days' },
] as const
const trendPointCount = 12

const comparisonLabel = computed(() => rangeOptions.find(option => option.value === props.range)?.comparison ?? '')
const current = computed(() => props.dashboard.summary.current)
const previous = computed(() => props.dashboard.summary.previous)

const chartSeries = [
    { key: 'succeeded', label: 'Successful', fillClass: 'fill-chart-context', keyClass: 'bg-chart-context' },
    { key: 'failed', label: 'Failed', fillClass: 'fill-chart-critical', keyClass: 'bg-chart-critical' },
]
const chartColumns = computed(() => {
    const queueBuckets = selectedQueue.value === 'all'
        ? null
        : props.dashboard.queueBuckets.find(item => item.queue === selectedQueue.value)?.buckets ?? []

    return props.dashboard.buckets.map((bucket, index) => ({
        timestamp: bucket.timestamp,
        values: queueBuckets === null
            ? { succeeded: bucket.succeeded, failed: bucket.failed }
            : { succeeded: queueBuckets[index]?.succeeded ?? 0, failed: queueBuckets[index]?.failed ?? 0 },
    }))
})
const queueOptions = computed(() => {
    const options = props.dashboard.queues.map(queue => ({ value: queue.queue, label: queue.label }))

    return options.some(option => option.value === selectedQueue.value) || selectedQueue.value === 'all'
        ? options
        : [...options, { value: selectedQueue.value, label: selectedQueue.value }]
})
const chartQueueLabel = computed(() => selectedQueue.value === 'all'
    ? 'all queues'
    : `the ${queueOptions.value.find(option => option.value === selectedQueue.value)?.label ?? selectedQueue.value} queue`)

/** The range's buckets folded into a short series for the stat tile sparklines. */
const trendGroups = computed(() => {
    const buckets = props.dashboard.buckets
    const groupSize = Math.max(1, Math.ceil(buckets.length / trendPointCount))
    const groups: Array<{ succeeded: number; failed: number }> = []

    for (let index = 0; index < buckets.length; index += groupSize) {
        groups.push(buckets.slice(index, index + groupSize).reduce(
            (total, bucket) => ({ succeeded: total.succeeded + bucket.succeeded, failed: total.failed + bucket.failed }),
            { succeeded: 0, failed: 0 },
        ))
    }

    return groups
})
const processedTrend = computed(() => trendGroups.value.map(group => group.succeeded + group.failed))
const failureRateTrend = computed(() => trendGroups.value.map(group => {
    const processed = group.succeeded + group.failed

    return processed === 0 ? 0 : (group.failed / processed) * 100
}))

function direction(difference: number): Comparison['direction'] {
    return difference > 0 ? 'up' : difference < 0 ? 'down' : 'flat'
}

function percentChange(currentValue: number | null, previousValue: number | null): Comparison {
    if (currentValue === null || previousValue === null || previousValue === 0) {
        return { change: null, direction: 'flat' }
    }

    const percent = Math.round(((currentValue - previousValue) / previousValue) * 100)

    return { change: `${percent > 0 ? '+' : ''}${percent}%`, direction: direction(percent) }
}

function pointChange(currentValue: number | null, previousValue: number | null): Comparison {
    if (currentValue === null || previousValue === null) {
        return { change: null, direction: 'flat' }
    }

    const points = Math.round((currentValue - previousValue) * 10) / 10

    return { change: `${points > 0 ? '+' : ''}${points} pts`, direction: direction(points) }
}

function durationLabel(milliseconds: number | null): string | null {
    if (milliseconds === null) {
        return null
    }

    if (milliseconds < 1000) {
        return `${milliseconds} ms`
    }

    return milliseconds < 60_000
        ? `${(milliseconds / 1000).toFixed(1)} s`
        : `${(milliseconds / 60_000).toFixed(1)} min`
}

const processedComparison = computed(() => percentChange(current.value.processed, previous.value.processed))
const failureRateComparison = computed(() => pointChange(current.value.failureRate, previous.value.failureRate))
const durationComparison = computed(() => percentChange(current.value.p95DurationMs, previous.value.p95DurationMs))
const waitComparison = computed(() => percentChange(current.value.p95WaitMs, previous.value.p95WaitMs))

function runsUrl(filters: Record<string, string>): string {
    return `${Routes.audit.backgroundJobs.runs}?${new URLSearchParams(filters)}`
}

function shortClassName(name: string): string {
    return name.split('\\').pop() ?? name
}

function liveCount(value: number | null): string {
    return value === null ? '—' : value.toLocaleString()
}

function visitOverview(only?: string[]): void {
    router.get(Routes.audit.backgroundJobs.overview, {
        range: selectedRange.value,
        queue: selectedQueue.value === 'all' ? undefined : selectedQueue.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only,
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
                        @change="visitOverview()"
                    >
                        <option v-for="option in rangeOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </label>
            </template>
        </PageHeader>

        <p class="-mt-3 text-xs text-muted" role="status" aria-live="polite">
            <span v-if="refreshError" class="text-danger">Refresh failed; showing the last successful update.</span>
            <template v-else>
                Updates every 15 seconds{{ isRefreshing ? ' · refreshing…' : '' }} · last updated <DateTime :value="dashboard.generatedAt" />
            </template>
        </p>

        <HealthBanner :health="dashboard.health" />

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Summary for the selected range">
            <StatTile
                label="Runs processed"
                :value="current.processed.toLocaleString()"
                :change="processedComparison.change"
                :direction="processedComparison.direction"
                up-is="neutral"
                :comparison-label="comparisonLabel"
                :trend="processedTrend"
            />
            <StatTile
                label="Failure rate"
                :value="current.failureRate === null ? null : `${current.failureRate}%`"
                :change="failureRateComparison.change"
                :direction="failureRateComparison.direction"
                up-is="bad"
                :comparison-label="comparisonLabel"
                :trend="failureRateTrend"
            />
            <StatTile
                label="Run time (p95)"
                :value="durationLabel(current.p95DurationMs)"
                :change="durationComparison.change"
                :direction="durationComparison.direction"
                up-is="bad"
                :comparison-label="comparisonLabel"
            />
            <StatTile
                label="Queue wait (p95)"
                :value="durationLabel(current.p95WaitMs)"
                :change="waitComparison.change"
                :direction="waitComparison.direction"
                up-is="bad"
                :comparison-label="comparisonLabel"
            />
        </section>

        <Card class="space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Throughput</h2>
                    <p class="mt-1 text-sm text-muted">Runs finished per period, split by outcome.</p>
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-foreground">
                    <span>Queue</span>
                    <select
                        v-model="selectedQueue"
                        class="min-h-10 rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                        @change="visitOverview(['queue'])"
                    >
                        <option value="all">All queues</option>
                        <option v-for="option in queueOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </label>
            </div>

            <StackedColumnGraph
                :series="chartSeries"
                :columns="chartColumns"
                :label="`Successful and failed runs over time for ${chartQueueLabel}`"
                empty-title="No finished runs in this range"
                empty-description="Throughput appears here once tracked jobs finish."
            />
        </Card>

        <div class="grid gap-4 xl:grid-cols-3">
            <Card class="space-y-4 xl:col-span-2">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Queues</h2>
                    <p class="mt-1 text-sm text-muted">
                        Runs finished in the selected range, beside what the {{ dashboard.driver }} queue holds right now.
                    </p>
                </div>

                <Table
                    density="compact"
                    :empty="dashboard.queues.length === 0"
                    empty-message="No queue activity in this range"
                    :columns="7"
                    :empty-icon="Icons.clock"
                >
                    <template #header>
                        <tr>
                            <TableHead>Queue</TableHead>
                            <TableHead align="end">Processed</TableHead>
                            <TableHead align="end">Failure rate</TableHead>
                            <TableHead align="end">Waiting</TableHead>
                            <TableHead align="end">Delayed</TableHead>
                            <TableHead align="end">Running</TableHead>
                            <TableHead align="end">Oldest waiting</TableHead>
                        </tr>
                    </template>

                    <TableRow v-for="queue in dashboard.queues" :key="queue.queue">
                        <TableCell>
                            <Link
                                prefetch
                                :href="runsUrl({ queue: queue.queue })"
                                class="font-medium text-foreground hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                            >
                                {{ queue.label }}
                            </Link>
                        </TableCell>
                        <TableCell align="end" class="tabular-nums">{{ queue.processed.toLocaleString() }}</TableCell>
                        <TableCell align="end" class="tabular-nums">
                            <template v-if="queue.failureRate === null">—</template>
                            <Link
                                v-else-if="queue.failed > 0"
                                prefetch
                                :href="runsUrl({ queue: queue.queue, status: 'failed' })"
                                class="font-medium text-danger hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                :title="`${queue.failed.toLocaleString()} failed`"
                            >
                                {{ queue.failureRate }}%
                            </Link>
                            <template v-else>0%</template>
                        </TableCell>
                        <TableCell align="end" class="tabular-nums">{{ liveCount(queue.waiting) }}</TableCell>
                        <TableCell align="end" class="tabular-nums">{{ liveCount(queue.delayed) }}</TableCell>
                        <TableCell align="end" class="tabular-nums">{{ liveCount(queue.running) }}</TableCell>
                        <TableCell align="end">
                            <RelativeTime :value="queue.oldestWaitingAt" fallback="—" />
                        </TableCell>
                    </TableRow>
                </Table>

                <p v-if="!dashboard.liveSizesAvailable" class="text-xs text-muted">
                    Waiting, delayed and running counts are unavailable because the queue backend could not be read.
                </p>
            </Card>

            <Card class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-foreground">Recent failures</h2>
                    <Link
                        prefetch
                        :href="runsUrl({ status: 'failed' })"
                        class="text-sm font-medium text-primary hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        View all
                    </Link>
                </div>

                <ul v-if="dashboard.recentFailures.length > 0" class="-mx-2 divide-y divide-border">
                    <li v-for="failure in dashboard.recentFailures" :key="failure.id">
                        <Link
                            prefetch
                            :href="Routes.audit.backgroundJobs.show(failure.id)"
                            class="block rounded-md px-2 py-2.5 hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                        >
                            <span class="flex items-baseline justify-between gap-3">
                                <span class="truncate text-sm font-medium text-foreground" :title="failure.job_name">
                                    {{ shortClassName(failure.job_name) }}
                                </span>
                                <RelativeTime :value="failure.failed_at" class="shrink-0 text-xs text-muted" />
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-muted">
                                {{ failure.exception_class ? shortClassName(failure.exception_class) : 'Unknown error' }} · {{ failure.queue_label }}
                            </span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                    No failures recorded in the last month.
                </p>
            </Card>
        </div>
    </div>
</template>
