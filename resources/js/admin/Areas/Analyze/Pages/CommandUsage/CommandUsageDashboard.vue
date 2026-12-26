<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import BarList from '@/admin/Components/Charts/BarList.vue'
import Card from '@/admin/Components/Ui/Card.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'
import StackedColumnGraph from '@/admin/Components/Charts/StackedColumnGraph.vue'
import StatTile from '@/admin/Components/Charts/StatTile.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import Table from '@/admin/Components/Table/Table.vue'
import TableCell from '@/admin/Components/Table/TableCell.vue'
import TableHead from '@/admin/Components/Table/TableHead.vue'
import TableRow from '@/admin/Components/Table/TableRow.vue'
import { useServerListSorting } from '@/admin/Composables/useTableSorting'
import { percentChange } from '@/admin/Utilities/PeriodComparison'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'
import { dayCount } from '@/admin/Areas/Analyze/days'
import { filterFieldClasses, filterLabelClasses } from '@/admin/Areas/Analyze/filterStyles'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/CommandUsage/CommandUsageDashboard']>()

const page = usePage()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)
const areFiltersExpanded = ref(false)

/** The props that change when only the commands table is sorted or paged. */
const tableProps = ['commands', 'sort', 'direction']
const onSort = useServerListSorting(() => ({ sort: props.sort, direction: props.direction }), tableProps)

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
    { key: 'executions', label: 'Executions', fillClass: 'fill-accent', keyClass: 'bg-accent' },
]

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const current = computed(() => props.dashboard.summary.current)
const previous = computed(() => props.dashboard.summary.previous)
const commandsComparison = computed(() => percentChange(current.value.commands, previous.value?.commands ?? null))
const executionsComparison = computed(() => percentChange(current.value.executions, previous.value?.executions ?? null))

const rangeDays = computed(() => dayCount(props.filters.from, props.filters.to))
const comparisonLabel = computed(() => rangeDays.value === 1 ? 'vs the day before' : `vs previous ${rangeDays.value} days`)

/** The applied filters besides the dates, which stay visible while the panel is collapsed. */
const activeFilters = computed(() => ([
    { key: 'command', label: 'Command', value: props.filters.command && `/${props.filters.command}` },
    { key: 'input', label: 'Contains', value: props.filters.input },
    { key: 'player', label: 'Player', value: props.filters.player },
    { key: 'actor_type', label: 'Run by', value: optionLabel(actorTypes, props.filters.actor_type) },
    { key: 'outcome', label: 'Outcome', value: optionLabel(outcomes, props.filters.outcome) },
    { key: 'op', label: 'OP status', value: optionLabel(opStatuses, props.filters.op) },
] as const).filter(filter => filter.value !== ''))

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
            description="Which commands are used, and how often. Commands are kept for one year."
        />

        <ErrorAlert v-if="hasErrors" :errors="errors" />

        <AnalyticsFilterCard
            v-model:from="filters.from"
            v-model:to="filters.to"
            :applied-from="props.filters.from"
            :applied-to="props.filters.to"
            :active-filters="activeFilters"
            :is-loading="isLoading"
            :has-errors="hasErrors"
            @apply="applyFilters"
            @clear="clearFilters"
            @remove="removeFilter"
        >
                <label for="usage-command" :class="filterLabelClasses">
                    Command
                    <input
                        id="usage-command"
                        v-model.trim="filters.command"
                        type="search"
                        list="usage-command-options"
                        maxlength="191"
                        autocomplete="off"
                        placeholder="All commands"
                        :class="filterFieldClasses"
                    >
                    <datalist id="usage-command-options">
                        <option v-for="command in commandOptions" :key="command" :value="command" />
                    </datalist>
                </label>
                <label for="usage-input" :class="filterLabelClasses">
                    Full command contains
                    <input
                        id="usage-input"
                        v-model.trim="filters.input"
                        type="search"
                        maxlength="255"
                        placeholder="e.g. creative"
                        :class="filterFieldClasses"
                    >
                </label>
                <label for="usage-player" :class="filterLabelClasses">
                    Player
                    <input
                        id="usage-player"
                        v-model.trim="filters.player"
                        type="search"
                        maxlength="255"
                        placeholder="Player name"
                        :class="filterFieldClasses"
                    >
                </label>
                <label for="usage-actor" :class="filterLabelClasses">
                    Run by
                    <select id="usage-actor" v-model="filters.actor_type" :class="filterFieldClasses">
                        <option value="">Anyone</option>
                        <option v-for="option in actorTypes" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
                <label for="usage-outcome" :class="filterLabelClasses">
                    Outcome
                    <select id="usage-outcome" v-model="filters.outcome" :class="filterFieldClasses">
                        <option value="">All outcomes</option>
                        <option v-for="option in outcomes" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
                <label for="usage-op" :class="filterLabelClasses">
                    OP status
                    <select id="usage-op" v-model="filters.op" :class="filterFieldClasses">
                        <option value="">With or without OP</option>
                        <option v-for="option in opStatuses" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
        </AnalyticsFilterCard>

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
                                v-if="props.is_admin"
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
