<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '../../../../Navigation/Routes'
import BarList from '../../../../Components/BarList.vue'
import Button from '../../../../Components/Button.vue'
import Card from '../../../../Components/Card.vue'
import ErrorAlert from '../../../../Components/ErrorAlert.vue'
import OutlinedButton from '../../../../Components/OutlinedButton.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import RelativeTime from '../../../../Components/RelativeTime.vue'
import StackedColumnGraph from '../../../../Components/StackedColumnGraph.vue'
import StatTile from '../../../../Components/StatTile.vue'
import SvgIcon, { Icons } from '../../../../Components/SvgIcon.vue'
import Table from '../../../../Components/Table.vue'
import TableCell from '../../../../Components/TableCell.vue'
import TableHead from '../../../../Components/TableHead.vue'
import TableRow from '../../../../Components/TableRow.vue'
import { useServerListSorting } from '../../../../Composables/useTableSorting'
import { formatDate } from '../../../../Utilities/DateFormatter'
import { percentChange } from '../../../../Utilities/PeriodComparison'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/CommandUsage/CommandUsageDashboard']>()

const page = usePage()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)
const areFiltersExpanded = ref(false)

/** The props that change when only the commands table is sorted or paged. */
const tableProps = ['commands', 'sort', 'direction']
const onSort = useServerListSorting(() => ({ sort: props.sort, direction: props.direction }), tableProps)

const dayInMilliseconds = 86_400_000

const rangePresets = [
    { days: 1, label: 'Today' },
    { days: 7, label: '7 days' },
    { days: 30, label: '30 days' },
    { days: 90, label: '90 days' },
    { days: 365, label: '1 year' },
]

const actorTypes = [
    { value: 'player', label: 'Player' },
    { value: 'console', label: 'Console' },
    { value: 'command_block', label: 'Command Block' },
    { value: 'rcon', label: 'RCON' },
    { value: 'unknown', label: 'Unknown' },
]

const outcomes = [
    { value: 'success', label: 'Success' },
    { value: 'failure', label: 'Failure' },
    { value: 'unknown', label: 'Unknown' },
    { value: 'not_recorded', label: 'Not recorded' },
]

const opStatuses = [
    { value: 'yes', label: 'As OP' },
    { value: 'no', label: 'Without OP' },
]

const columns = [
    { key: 'command', label: 'Command', align: 'start' },
    { key: 'executions', label: 'Executions', align: 'end' },
    { key: 'players', label: 'Players', align: 'end' },
    { key: 'opExecutions', label: 'As OP', align: 'end' },
    { key: 'failures', label: 'Failures', align: 'end' },
    { key: 'lastUsedAt', label: 'Last used', align: 'end' },
] as const

const chartSeries = [
    { key: 'executions', label: 'Executions', fillClass: 'fill-chart-highlight', keyClass: 'bg-chart-highlight' },
]

const fieldClasses = 'min-h-10 w-full rounded-md border border-border-strong bg-surface px-3 text-sm text-foreground placeholder:text-muted focus:border-primary focus:ring-focus'
const labelClasses = 'flex flex-col gap-1.5 text-sm font-medium text-foreground'

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const current = computed(() => props.dashboard.summary.current)
const previous = computed(() => props.dashboard.summary.previous)
const commandsComparison = computed(() => percentChange(current.value.commands, previous.value.commands))
const executionsComparison = computed(() => percentChange(current.value.executions, previous.value.executions))

const rangeDays = computed(() => dayCount(props.filters.from, props.filters.to))
const comparisonLabel = computed(() => rangeDays.value === 1 ? 'vs the day before' : `vs previous ${rangeDays.value} days`)
const activePresetDays = computed(() => props.filters.to === utcDay(0) ? rangeDays.value : null)
const rangeLabel = computed(() => {
    const from = calendarDayLabel(props.filters.from)
    const to = calendarDayLabel(props.filters.to)

    return from === to ? from : `${from} – ${to}`
})

/** The applied filters besides the dates, which stay visible while the panel is collapsed. */
const activeFilters = computed(() => ([
    { key: 'command', label: 'Command', value: props.filters.command && `/${props.filters.command}` },
    { key: 'input', label: 'Contains', value: props.filters.input },
    { key: 'player', label: 'Player', value: props.filters.player },
    { key: 'actor_type', label: 'Run by', value: optionLabel(actorTypes, props.filters.actor_type) },
    { key: 'outcome', label: 'Outcome', value: optionLabel(outcomes, props.filters.outcome) },
    { key: 'op', label: 'OP status', value: optionLabel(opStatuses, props.filters.op) },
] as const).filter(filter => filter.value !== ''))

// A rejected value has to be visible to be corrected.
watch(hasErrors, (isInvalid) => {
    if (isInvalid) {
        areFiltersExpanded.value = true
    }
}, { immediate: true })

const chartColumns = computed(() => props.dashboard.timeline.map(bucket => ({
    timestamp: bucket.start,
    values: { executions: bucket.executions },
})))

const actorBars = computed(() => props.dashboard.actorTypes.map(row => ({
    key: row.actorType,
    label: optionLabel(actorTypes, row.actorType),
    value: row.executions,
})))

function optionLabel(options: Array<{ value: string, label: string }>, value: string): string {
    return options.find(option => option.value === value)?.label ?? value
}

/** A UTC calendar day, as the server counts days. */
function utcDay(daysAgo: number): string {
    return new Date(Date.now() - daysAgo * dayInMilliseconds).toISOString().slice(0, 10)
}

function calendarDayLabel(day: string): string {
    return formatDate(new Date(`${day}T00:00:00`)) ?? day
}

function dayCount(from: string, to: string): number {
    return Math.round((Date.parse(to) - Date.parse(from)) / dayInMilliseconds) + 1
}

function applyFilters(): void {
    const query: Record<string, string> = Object.fromEntries(
        Object.entries(filters).filter(([, value]) => value !== '')
    )

    if (props.sort && props.direction) {
        Object.assign(query, { sort: props.sort, direction: props.direction })
    }

    router.get(Routes.analyze.commandUsage, query, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onStart: () => {
            isLoading.value = true
        },
        onFinish: () => {
            isLoading.value = false
        },
    })
}

function applyPreset(days: number): void {
    filters.from = utcDay(days - 1)
    filters.to = utcDay(0)
    applyFilters()
}

function clearFilters(): void {
    Object.assign(filters, { command: '', input: '', player: '', actor_type: '', outcome: '', op: '' })
    applyFilters()
}

function removeFilter(key: typeof activeFilters.value[number]['key']): void {
    filters[key] = ''
    applyFilters()
}

/** Narrows the page to what was selected in a chart or table. */
function filterBy(field: 'command' | 'actor_type', value: string): void {
    filters[field] = value
    applyFilters()
}

function shareLabel(part: number, whole: number): string {
    return whole === 0 ? '—' : `${Math.round((part / whole) * 100)}%`
}

function auditLogUrl(command: string): string {
    return `${Routes.audit.commandExecutions}?${new URLSearchParams({ search: command })}`
}

function paginationLabel(label: string): string {
    return label.replace(/&laquo;|&raquo;/g, '').trim()
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Analyze Command Usage" />

        <PageHeader
            title="Command Usage"
            description="Which commands are used, and how often."
        />

        <ErrorAlert v-if="hasErrors" :errors="errors" />

        <Card padding="none">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3 p-4">
                <div class="flex flex-wrap gap-1 rounded-lg bg-surface-muted p-1" role="group" aria-label="Date range presets">
                    <button
                        v-for="preset in rangePresets"
                        :key="preset.days"
                        type="button"
                        :aria-pressed="activePresetDays === preset.days"
                        class="min-h-8 rounded-md px-2.5 text-sm font-medium transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus sm:px-3"
                        :class="activePresetDays === preset.days
                            ? 'bg-surface text-foreground shadow-xs'
                            : 'text-muted hover:text-foreground'"
                        @click="applyPreset(preset.days)"
                    >
                        {{ preset.label }}
                    </button>
                </div>
                <p class="text-sm text-muted">{{ rangeLabel }} (UTC)</p>

                <Button
                    variant="outline"
                    class="ml-auto"
                    :aria-expanded="areFiltersExpanded"
                    aria-controls="usage-filters"
                    :aria-label="areFiltersExpanded ? 'Hide filters' : 'Show filters'"
                    @click="areFiltersExpanded = !areFiltersExpanded"
                >
                    <SvgIcon :svg="Icons.filter" aria-hidden="true" />
                    <span>Filters</span>
                    <span
                        v-if="activeFilters.length > 0"
                        class="inline-flex min-w-5 items-center justify-center rounded-full bg-primary px-1.5 py-0.5 text-xs font-semibold text-primary-foreground"
                        aria-hidden="true"
                    >
                        {{ activeFilters.length }}
                    </span>
                    <span v-if="activeFilters.length > 0" class="sr-only">{{ activeFilters.length }} active</span>
                </Button>
            </div>

            <ul v-if="activeFilters.length > 0" class="flex flex-wrap gap-2 px-4 pb-4" aria-label="Active filters">
                <li v-for="filter in activeFilters" :key="filter.key" class="max-w-full">
                    <button
                        type="button"
                        class="inline-flex min-h-7 max-w-full items-center gap-1.5 rounded-full border border-border bg-surface-muted pl-3 pr-2 text-xs text-foreground transition-colors hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                        :aria-label="`Remove filter ${filter.label}: ${filter.value}`"
                        @click="removeFilter(filter.key)"
                    >
                        <span class="text-muted">{{ filter.label }}</span>
                        <span class="truncate font-medium">{{ filter.value }}</span>
                        <SvgIcon :svg="Icons.close" class="size-3 shrink-0 text-muted" aria-hidden="true" />
                    </button>
                </li>
            </ul>

            <div
                id="usage-filters"
                :inert="!areFiltersExpanded"
                class="grid transition-[grid-template-rows] duration-base ease-out"
                :class="areFiltersExpanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
            >
                <div class="min-h-0 overflow-hidden">
                    <form
                        class="space-y-4 border-t border-border bg-surface-muted p-4 transition-opacity duration-base"
                        :class="areFiltersExpanded ? 'opacity-100' : 'opacity-0'"
                        aria-label="Filters"
                        @submit.prevent="applyFilters"
                    >
                        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <label for="usage-from" :class="labelClasses">
                                From
                                <input id="usage-from" v-model="filters.from" type="date" :max="filters.to" required :class="fieldClasses">
                            </label>
                            <label for="usage-to" :class="labelClasses">
                                To
                                <input id="usage-to" v-model="filters.to" type="date" :min="filters.from" required :class="fieldClasses">
                            </label>
                            <label for="usage-command" :class="labelClasses">
                                Command
                                <input
                                    id="usage-command"
                                    v-model.trim="filters.command"
                                    type="search"
                                    list="usage-command-options"
                                    maxlength="191"
                                    autocomplete="off"
                                    placeholder="All commands"
                                    :class="fieldClasses"
                                >
                                <datalist id="usage-command-options">
                                    <option v-for="command in commandOptions" :key="command" :value="command" />
                                </datalist>
                            </label>
                            <label for="usage-input" :class="labelClasses">
                                Full command contains
                                <input
                                    id="usage-input"
                                    v-model.trim="filters.input"
                                    type="search"
                                    maxlength="255"
                                    placeholder="e.g. creative"
                                    :class="fieldClasses"
                                >
                            </label>
                            <label for="usage-player" :class="labelClasses">
                                Player
                                <input
                                    id="usage-player"
                                    v-model.trim="filters.player"
                                    type="search"
                                    maxlength="255"
                                    placeholder="Player name"
                                    :class="fieldClasses"
                                >
                            </label>
                            <label for="usage-actor" :class="labelClasses">
                                Run by
                                <select id="usage-actor" v-model="filters.actor_type" :class="fieldClasses">
                                    <option value="">Anyone</option>
                                    <option v-for="option in actorTypes" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </label>
                            <label for="usage-outcome" :class="labelClasses">
                                Outcome
                                <select id="usage-outcome" v-model="filters.outcome" :class="fieldClasses">
                                    <option value="">All outcomes</option>
                                    <option v-for="option in outcomes" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </label>
                            <label for="usage-op" :class="labelClasses">
                                OP status
                                <select id="usage-op" v-model="filters.op" :class="fieldClasses">
                                    <option value="">With or without OP</option>
                                    <option v-for="option in opStatuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </label>
                        </div>

                        <div class="flex flex-wrap justify-end gap-2">
                            <OutlinedButton variant="secondary" :disabled="activeFilters.length === 0" @click="clearFilters">
                                Clear filters
                            </OutlinedButton>
                            <OutlinedButton variant="secondary" type="submit" :disabled="isLoading">
                                Apply filters
                            </OutlinedButton>
                        </div>
                    </form>
                </div>
            </div>
        </Card>

        <div class="space-y-6 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <section class="grid gap-4 sm:grid-cols-2" aria-label="Summary for the selected range">
                <StatTile
                    label="Different commands"
                    :value="current.commands.toLocaleString()"
                    :change="commandsComparison.change"
                    :direction="commandsComparison.direction"
                    up-is="neutral"
                    :comparison-label="comparisonLabel"
                />
                <StatTile
                    label="Commands executed"
                    :value="current.executions.toLocaleString()"
                    :change="executionsComparison.change"
                    :direction="executionsComparison.direction"
                    up-is="neutral"
                    :comparison-label="comparisonLabel"
                />
            </section>

            <div class="grid gap-4 xl:grid-cols-3">
                <Card class="min-w-0 space-y-4 xl:col-span-2">
                    <div>
                        <h2 class="text-base font-semibold text-foreground">Executions over time</h2>
                        <p class="mt-1 text-sm text-muted">
                            Commands run per {{ dashboard.interval }}.
                        </p>
                    </div>
                    <StackedColumnGraph
                        :series="chartSeries"
                        :columns="chartColumns"
                        :unit="dashboard.interval === 'hour' ? 'moment' : 'day'"
                        :label="`Commands run per ${dashboard.interval}`"
                        empty-title="No commands match these filters"
                        empty-description="Try a longer date range or fewer filters."
                    />
                </Card>

                <Card class="space-y-4">
                    <h2 class="text-base font-semibold text-foreground">Run by</h2>
                    <BarList
                        :items="actorBars"
                        :total="current.executions"
                        label="Executions by who ran them"
                        empty-message="No commands match these filters."
                        select-label="Filter by"
                        :on-select="(actorType: string) => filterBy('actor_type', actorType)"
                    />
                </Card>
            </div>

            <Card padding="none">
                <div class="border-b border-border p-4">
                    <h2 class="text-base font-semibold text-foreground">Commands</h2>
                    <p class="mt-1 text-sm text-muted" aria-live="polite">
                        Showing {{ commands.from ?? 0 }}-{{ commands.to ?? 0 }} of {{ commands.total }} commands
                    </p>
                </div>
                <Table
                    density="compact"
                    :empty="commands.data.length === 0"
                    empty-message="No commands match these filters"
                    :columns="columns.length + 1"
                    :empty-icon="Icons.prompt"
                >
                    <template #header>
                        <tr>
                            <TableHead
                                v-for="column in columns"
                                :key="column.key"
                                :align="column.align"
                                sortable
                                :sort-direction="sort === column.key ? direction : null"
                                @sort="onSort(column.key)"
                            >
                                {{ column.label }}
                            </TableHead>
                            <TableHead align="end">Actions</TableHead>
                        </tr>
                    </template>

                    <TableRow v-for="row in commands.data" :key="row.command">
                        <TableCell>
                            <button
                                type="button"
                                class="font-medium text-foreground hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                :title="`Filter by /${row.command}`"
                                @click="filterBy('command', row.command)"
                            >
                                /{{ row.command }}
                            </button>
                        </TableCell>
                        <TableCell align="end" class="tabular-nums">{{ row.executions.toLocaleString() }}</TableCell>
                        <TableCell align="end" class="tabular-nums">{{ row.players.toLocaleString() }}</TableCell>
                        <TableCell align="end" class="tabular-nums">
                            {{ row.opExecutions.toLocaleString() }}
                            <span class="text-muted">({{ shareLabel(row.opExecutions, row.executions) }})</span>
                        </TableCell>
                        <TableCell align="end" class="tabular-nums" :class="row.failures > 0 ? 'font-medium text-danger' : ''">
                            {{ row.failures.toLocaleString() }}
                        </TableCell>
                        <TableCell align="end" class="whitespace-nowrap"><RelativeTime :value="row.lastUsedAt" /></TableCell>
                        <TableCell align="end" class="whitespace-nowrap">
                            <Link
                                :href="auditLogUrl(row.command)"
                                class="font-medium text-primary hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                :aria-label="`View /${row.command} in the audit log`"
                            >
                                View log
                            </Link>
                        </TableCell>
                    </TableRow>
                </Table>

                <nav
                    v-if="commands.last_page > 1"
                    aria-label="Command pages"
                    class="flex flex-wrap items-center justify-end gap-1 border-t border-border p-4"
                >
                    <template v-for="(link, index) in commands.links" :key="`${index}-${link.label}`">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            :only="tableProps"
                            preserve-scroll
                            preserve-state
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
            </Card>
        </div>
    </div>
</template>
