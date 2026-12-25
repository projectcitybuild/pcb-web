<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { watchDebounced } from '@vueuse/core'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import StatusFilterLinks from '@/admin/Components/Ui/StatusFilterLinks.vue'
import { useServerListSorting } from '@/admin/Composables/useTableSorting'
import useToast from '@/admin/Composables/useToast'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'
import RunStatusBadge from './Partials/RunStatusBadge.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['audit/BackgroundJobs/RunList']>()
const toast = useToast()
const filters = reactive({ ...props.filters })
const onSort = useServerListSorting(() => ({ sort: props.sort, direction: props.direction }))
const selectedRunIds = ref<Set<string>>(new Set())
const isRetrying = ref(false)

const statusOptions = [
    { value: 'failed', label: 'Failed' },
    { value: 'retryable', label: 'Awaiting retry' },
    { value: 'stuck', label: 'Stuck' },
    { value: 'running', label: 'Running' },
    { value: 'queued', label: 'Queued' },
    { value: 'succeeded', label: 'Successful' },
]

/** Filters in the collapsible panel; status has its own tabs, search and job sit in the toolbar. */
const activeFilterCount = computed(() => [
    filters.queue,
    filters.from,
    filters.to,
].filter(Boolean).length)

/** Everything but status, so the status tabs keep the other filters and the sort. */
const statusTabQuery = computed(() => ({
    ...Object.fromEntries(Object.entries(props.filters).filter(([key]) => key !== 'status')),
    ...(props.sort && props.direction ? { sort: props.sort, direction: props.direction } : {}),
}))

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const fields = [
    { key: 'select', label: '', sortable: false },
    { key: 'job_name', label: 'Job' },
    { key: 'status', label: 'Status' },
    { key: 'queue', label: 'Queue' },
    { key: 'attempts', label: 'Attempts' },
    { key: 'exception_class', label: 'Error', sortable: false },
    { key: 'duration_ms', label: 'Duration' },
    { key: 'queued_at', label: 'Queued' },
]

const retryableRunIds = computed(() => props.runs.data.filter(run => run.can_retry).map(run => run.id))
const selectionState = computed(() => {
    const selectedCount = retryableRunIds.value.filter(id => selectedRunIds.value.has(id)).length

    return {
        all: selectedCount > 0 && selectedCount === retryableRunIds.value.length,
        some: selectedCount > 0 && selectedCount < retryableRunIds.value.length,
    }
})

/** Drop selections that are no longer on the page or no longer retryable. */
watch(retryableRunIds, (ids) => {
    selectedRunIds.value = new Set([...selectedRunIds.value].filter(id => ids.includes(id)))
})

function toggleRunSelection(id: string, isSelected: boolean): void {
    const ids = new Set(selectedRunIds.value)

    if (isSelected) {
        ids.add(id)
    } else {
        ids.delete(id)
    }

    selectedRunIds.value = ids
}

function toggleAllRunSelection(isSelected: boolean): void {
    selectedRunIds.value = new Set(isSelected ? retryableRunIds.value : [])
}

function retrySelectedRuns(): void {
    if (isRetrying.value || selectedRunIds.value.size === 0) {
        return
    }

    isRetrying.value = true

    router.post(Routes.audit.backgroundJobs.retryMany, { ids: [...selectedRunIds.value] }, {
        preserveScroll: true,
        onSuccess: () => {
            selectedRunIds.value = new Set()
        },
        onError: (errors) => {
            toast.error(errors.ids ?? Object.values(errors)[0] ?? 'The selected runs could not be retried.')
        },
        onHttpException: () => {
            toast.error('The selected runs could not be retried. Refresh the page and try again.')
        },
        onNetworkError: () => {
            toast.error('Could not reach the server. Check your connection and try again.')
        },
        onFinish: () => {
            isRetrying.value = false
        },
    })
}

function visitFilteredResults(): void {
    const query = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== '')
    )

    if (props.sort && props.direction) {
        Object.assign(query, { sort: props.sort, direction: props.direction })
    }

    router.get(props.indexUrl, query, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    })
}

watchDebounced(() => filters.search, visitFilteredResults, { debounce: 350, maxWait: 1500 })
watch(() => [filters.queue, filters.from, filters.to], visitFilteredResults)

function clearFilters(): void {
    filters.queue = ''
    filters.from = ''
    filters.to = ''
}

function clearJobFilter(): void {
    filters.job = ''
    visitFilteredResults()
}

function paginationLabel(label: string): string {
    return label.replace(/&laquo;|&raquo;/g, '').trim()
}

function shortClassName(name: string): string {
    return name.split('\\').pop() ?? name
}

function attemptsLabel(run: App.Http.Data.Admin.Auditing.BackgroundJobs.AdminBackgroundJobRunListData): string {
    return run.max_attempts === null ? `${run.attempts}` : `${run.attempts}/${run.max_attempts}`
}

function durationLabel(milliseconds: number | null): string {
    if (milliseconds === null) {
        return '—'
    }

    return milliseconds < 1000
        ? `${milliseconds} ms`
        : `${(milliseconds / 1000).toFixed(1)} s`
}
</script>

<template>
    <Head title="Background Job Runs" />

    <div class="space-y-6">
        <PageHeader title="Runs" description="Every tracked background job run from the last month." />

        <StatusFilterLinks
            :href="indexUrl"
            :status="filters.status || null"
            :options="statusOptions"
            :query="statusTabQuery"
            ariaLabel="Filter runs by status"
        />

        <ListPage
            :from="runs.from"
            :to="runs.to"
            :total="runs.total"
            count-label="job runs"
            :filter-count="activeFilterCount"
        >
            <template #controls>
                <div v-if="selectedRunIds.size > 0" class="flex items-center gap-2" role="group" aria-label="Selected runs">
                    <span class="text-sm text-muted" aria-live="polite">{{ selectedRunIds.size }} selected</span>
                    <OutlinedButton variant="primary" size="sm" :loading="isRetrying" :disabled="isRetrying" @click="retrySelectedRuns">
                        Retry selected
                    </OutlinedButton>
                    <OutlinedButton variant="secondary" size="sm" :disabled="isRetrying" @click="toggleAllRunSelection(false)">
                        Clear selection
                    </OutlinedButton>
                </div>
                <button
                    v-if="filters.job"
                    type="button"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-border bg-surface-muted px-3 text-sm text-foreground hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    :title="filters.job"
                    @click="clearJobFilter"
                >
                    Job: {{ shortClassName(filters.job) }}
                    <span aria-hidden="true">×</span>
                    <span class="sr-only">(remove job filter)</span>
                </button>
                <label for="job-search" class="sr-only">Search runs</label>
                <input
                    id="job-search"
                    v-model.trim="filters.search"
                    type="search"
                    maxlength="255"
                    placeholder="Search job, queue or error"
                    class="min-h-10 w-64 rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground placeholder:text-muted focus:border-primary focus:ring-focus"
                >
            </template>

            <template #filters>
                <div class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label for="job-queue" class="flex flex-col gap-1.5 text-sm font-medium text-foreground">
                            Queue
                            <select
                                id="job-queue"
                                v-model="filters.queue"
                                class="min-h-10 w-full rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                            >
                                <option value="">All queues</option>
                                <option v-for="queue in props.queueOptions" :key="queue.value" :value="queue.value">
                                    {{ queue.label }}
                                </option>
                            </select>
                        </label>

                        <label for="job-from" class="flex flex-col gap-1.5 text-sm font-medium text-foreground">
                            Dispatched from
                            <input
                                id="job-from"
                                v-model="filters.from"
                                type="date"
                                :max="filters.to || undefined"
                                class="min-h-10 w-full rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                            >
                        </label>

                        <label for="job-to" class="flex flex-col gap-1.5 text-sm font-medium text-foreground">
                            Dispatched to
                            <input
                                id="job-to"
                                v-model="filters.to"
                                type="date"
                                :min="filters.from || undefined"
                                class="min-h-10 w-full rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground focus:border-primary focus:ring-focus"
                            >
                        </label>
                    </div>

                    <div class="flex justify-end">
                        <OutlinedButton variant="secondary" :disabled="activeFilterCount === 0" @click="clearFilters">
                            Clear filters
                        </OutlinedButton>
                    </div>
                </div>
            </template>

            <DataTable
                :fields="fields"
                :rows="runs.data"
                :sort="props.sort"
                :direction="props.direction"
                :on-sort="onSort"
                empty-message="No job runs match these filters."
                :empty-icon="Icons.clockSearch"
            >
                <template #header-select>
                    <input
                        type="checkbox"
                        aria-label="Select every retryable run on this page"
                        :checked="selectionState.all"
                        :indeterminate="selectionState.some"
                        :disabled="retryableRunIds.length === 0"
                        @change="toggleAllRunSelection(($event.target as HTMLInputElement).checked)"
                    >
                </template>
                <template #select="{ item }">
                    <input
                        v-if="item.can_retry"
                        type="checkbox"
                        :aria-label="`Select ${shortClassName(item.job_name)} for retry`"
                        :checked="selectedRunIds.has(item.id)"
                        @change="toggleRunSelection(item.id, ($event.target as HTMLInputElement).checked)"
                    >
                </template>
                <template #job_name="{ item }">
                    <span class="font-medium text-foreground" :title="item.job_name">{{ shortClassName(item.job_name) }}</span>
                </template>
                <template #status="{ item }">
                    <RunStatusBadge :status="item.status" :is-stuck="item.is_stuck" />
                </template>
                <template #queue="{ item }">
                    {{ item.queue_label }}
                </template>
                <template #attempts="{ item }">
                    <span class="tabular-nums">{{ attemptsLabel(item) }}</span>
                </template>
                <template #exception_class="{ item }">
                    <span v-if="item.exception_class" class="font-mono text-xs text-danger" :title="item.exception_class">
                        {{ shortClassName(item.exception_class) }}
                    </span>
                    <span v-else class="text-subtle">—</span>
                </template>
                <template #duration_ms="{ item }">
                    <span class="tabular-nums">{{ durationLabel(item.duration_ms) }}</span>
                </template>
                <template #queued_at="{ item }">
                    <RelativeTime :value="item.queued_at" fallback="Not available" />
                </template>
                <template #actions="{ item }">
                    <LinkButton :href="item.show_url" variant="outline" size="sm">
                        View
                    </LinkButton>
                </template>
            </DataTable>

            <template #footer>
                <div class="flex flex-wrap items-center justify-end gap-4">
                    <nav
                        v-if="runs.last_page > 1"
                        aria-label="Background job pages"
                        class="flex flex-wrap items-center justify-end gap-1"
                    >
                        <template v-for="(link, index) in runs.links" :key="`${index}-${link.label}`">
                            <Link
                                prefetch
                                v-if="link.url"
                                :href="link.url"
                                :aria-current="link.active ? 'page' : undefined"
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                :class="link.active
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border bg-surface text-foreground hover:bg-surface-hover'"
                            >
                                {{ paginationLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                aria-disabled="true"
                                class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-md border border-border bg-surface-muted px-3 text-sm text-subtle"
                            >
                                {{ paginationLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </div>
            </template>
        </ListPage>
    </div>
</template>
