<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import Badge from '../../../../Components/Badge.vue'
import Card from '../../../../Components/Card.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import RelativeTime from '../../../../Components/RelativeTime.vue'
import Table from '../../../../Components/Table.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import TableCell from '../../../../Components/TableCell.vue'
import TableHead from '../../../../Components/TableHead.vue'
import TableRow from '../../../../Components/TableRow.vue'
import { nextTableSort, type TableSortState } from '../../../../Composables/useTableSorting'

type JobRow = AdminInertiaPageProps['audit/BackgroundJobs/Jobs']['jobs'][number]
type SortKey = 'jobName' | 'processed' | 'failureRate' | 'medianDurationMs' | 'p95DurationMs' | 'lastSucceededAt' | 'lastFailedAt'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/Jobs']>()

const selectedRange = ref(props.range)
const search = ref('')
const sortState = ref<TableSortState>({ sort: null, direction: null })

const rangeOptions = [
    { value: '24h', label: 'Last 24 hours' },
    { value: '7d', label: 'Last 7 days' },
    { value: '30d', label: 'Last 30 days' },
] as const

const columns: Array<{ key: SortKey; label: string; align: 'start' | 'end' }> = [
    { key: 'jobName', label: 'Job', align: 'start' },
    { key: 'processed', label: 'Runs', align: 'end' },
    { key: 'failureRate', label: 'Failure rate', align: 'end' },
    { key: 'medianDurationMs', label: 'Median', align: 'end' },
    { key: 'p95DurationMs', label: 'p95', align: 'end' },
    { key: 'lastSucceededAt', label: 'Last success', align: 'end' },
    { key: 'lastFailedAt', label: 'Last failure', align: 'end' },
]

/** Rows arrive ordered by failures, then volume; sorting a column overrides that. */
const visibleJobs = computed(() => {
    const term = search.value.trim().toLowerCase()
    const rows = term === ''
        ? [...props.jobs]
        : props.jobs.filter(job => job.jobName.toLowerCase().includes(term))
    const { sort, direction } = sortState.value

    if (!sort || !direction) {
        return rows
    }

    const key = sort as SortKey

    return rows.sort((left, right) => {
        const leftValue = left[key]
        const rightValue = right[key]

        // Empty values sink to the bottom whichever way the column is sorted.
        if (leftValue === null || rightValue === null) {
            return leftValue === rightValue ? 0 : leftValue === null ? 1 : -1
        }

        const comparison = typeof leftValue === 'number' && typeof rightValue === 'number'
            ? leftValue - rightValue
            : String(leftValue).localeCompare(String(rightValue))

        return direction === 'asc' ? comparison : -comparison
    })
})

function sortBy(key: SortKey): void {
    sortState.value = nextTableSort(sortState.value, key)
}

function changeRange(): void {
    router.get(Routes.audit.backgroundJobs.jobs, { range: selectedRange.value }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

/** The most recent outcome was a failure. */
function isFailing(job: JobRow): boolean {
    return job.lastFailedAt !== null && (job.lastSucceededAt === null || job.lastFailedAt > job.lastSucceededAt)
}

function runsUrl(filters: Record<string, string>): string {
    return `${Routes.audit.backgroundJobs.runs}?${new URLSearchParams(filters)}`
}

function shortClassName(name: string): string {
    return name.split('\\').pop() ?? name
}

function namespaceOf(name: string): string {
    const separator = name.lastIndexOf('\\')

    return separator === -1 ? '' : name.slice(0, separator)
}

function durationLabel(milliseconds: number | null): string {
    if (milliseconds === null) {
        return '—'
    }

    if (milliseconds < 1000) {
        return `${milliseconds} ms`
    }

    return milliseconds < 60_000
        ? `${(milliseconds / 1000).toFixed(1)} s`
        : `${(milliseconds / 60_000).toFixed(1)} min`
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Background Job Statistics" />

        <PageHeader title="Jobs" description="How each job class has behaved: volume, failures and run time.">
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

        <Card padding="none">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border p-4">
                <p class="text-sm text-muted" aria-live="polite">
                    {{ visibleJobs.length }} of {{ jobs.length }} {{ jobs.length === 1 ? 'job' : 'jobs' }}.
                    Last success and failure look across the past month.
                </p>
                <label for="job-statistics-search" class="sr-only">Search jobs</label>
                <input
                    id="job-statistics-search"
                    v-model="search"
                    type="search"
                    placeholder="Search jobs"
                    class="min-h-10 w-64 rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground placeholder:text-muted focus:border-primary focus:ring-focus"
                >
            </div>

            <Table
                density="compact"
                class="border-0"
                :empty="visibleJobs.length === 0"
                :empty-message="jobs.length === 0 ? 'No job runs recorded yet' : 'No jobs match your search'"
                :columns="columns.length"
                :empty-icon="Icons.cube"
            >
                <template #header>
                    <tr>
                        <TableHead
                            v-for="column in columns"
                            :key="column.key"
                            :align="column.align"
                            sortable
                            :sort-direction="sortState.sort === column.key ? sortState.direction : null"
                            @sort="sortBy(column.key)"
                        >
                            {{ column.label }}
                        </TableHead>
                    </tr>
                </template>

                <TableRow v-for="job in visibleJobs" :key="job.jobName">
                    <TableCell>
                        <div class="flex items-center gap-2">
                            <Link
                                prefetch
                                :href="runsUrl({ job: job.jobName })"
                                class="font-medium text-foreground hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                :title="job.jobName"
                            >
                                {{ shortClassName(job.jobName) }}
                            </Link>
                            <Badge v-if="isFailing(job)" variant="danger" size="sm" dot>Failing</Badge>
                        </div>
                        <p v-if="namespaceOf(job.jobName)" class="mt-0.5 truncate text-xs text-muted">{{ namespaceOf(job.jobName) }}</p>
                    </TableCell>
                    <TableCell align="end" class="tabular-nums">{{ job.processed.toLocaleString() }}</TableCell>
                    <TableCell align="end" class="tabular-nums">
                        <template v-if="job.failureRate === null">—</template>
                        <Link
                            v-else-if="job.failed > 0"
                            prefetch
                            :href="runsUrl({ job: job.jobName, status: 'failed' })"
                            class="font-medium text-danger hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                            :title="`${job.failed.toLocaleString()} failed`"
                        >
                            {{ job.failureRate }}%
                        </Link>
                        <template v-else>0%</template>
                    </TableCell>
                    <TableCell align="end" class="tabular-nums">{{ durationLabel(job.medianDurationMs) }}</TableCell>
                    <TableCell align="end" class="tabular-nums">{{ durationLabel(job.p95DurationMs) }}</TableCell>
                    <TableCell align="end"><RelativeTime :value="job.lastSucceededAt" fallback="Never" /></TableCell>
                    <TableCell align="end"><RelativeTime :value="job.lastFailedAt" fallback="Never" /></TableCell>
                </TableRow>
            </Table>
        </Card>
    </div>
</template>
