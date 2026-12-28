<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import Card from '@/admin/Components/Ui/Card.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import FunnelChart from '@/admin/Components/Charts/FunnelChart.vue'
import HeatmapTable from '@/admin/Components/Charts/HeatmapTable.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ProportionBar from '@/admin/Components/Charts/ProportionBar.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'
import StackedColumnGraph from '@/admin/Components/Charts/StackedColumnGraph.vue'
import StatTile from '@/admin/Components/Charts/StatTile.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import Table from '@/admin/Components/Table/Table.vue'
import TableCell from '@/admin/Components/Table/TableCell.vue'
import TableHead from '@/admin/Components/Table/TableHead.vue'
import TableRow from '@/admin/Components/Table/TableRow.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import { formatDate, formatPlayTime } from '@/admin/Utilities/DateFormatter'
import { percentChange } from '@/admin/Utilities/PeriodComparison'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'
import { dayCount } from '@/admin/Areas/Analyze/days'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/PlayerRetention/PlayerRetentionDashboard']>()

const page = usePage()
const { can } = usePermissions()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const rangeDays = computed(() => dayCount(props.filters.from, props.filters.to))
const comparisonLabel = computed(() => rangeDays.value === 1 ? 'vs the day before' : `vs previous ${rangeDays.value} days`)

const tiles = computed(() => ([
    { key: 'dailyActive', label: 'Players per day, on average' },
    { key: 'weeklyActive', label: 'Players in the last 7 days of the range' },
    { key: 'monthlyActive', label: 'Players in the last 30 days of the range' },
    { key: 'newPlayers', label: 'New players' },
    { key: 'returningPlayers', label: 'Returning players' },
    { key: 'medianSessionSeconds', label: 'Typical session' },
] as const).map(({ key, label }) => {
    const value = props.current[key]

    return {
        key,
        label,
        value: value === null ? null : key === 'medianSessionSeconds' ? formatPlayTime(value) : value.toLocaleString(),
        ...percentChange(value, props.previous[key]),
    }
}))

const chartSeries = [
    { key: 'returningPlayers', label: 'Returning', fillClass: 'fill-chart-context', keyClass: 'bg-chart-context' },
    { key: 'newPlayers', label: 'New', fillClass: 'fill-accent', keyClass: 'bg-accent' },
]
const chartColumns = computed(() => props.timeline.map(({ start, newPlayers, returningPlayers }) => ({
    timestamp: start,
    values: { newPlayers, returningPlayers },
})))

const accountSegments = computed(() => [
    { key: 'linked', label: 'Linked account', value: props.accounts.linked, barClass: 'bg-accent' },
    { key: 'notLinked', label: 'No linked account', value: props.accounts.notLinked, barClass: 'bg-chart-context' },
])

const funnelSteps = computed(() => [
    { key: 'joined', label: 'Joined', description: 'Played for the first time', value: props.retentionFunnel.players },
    { key: 'day1', label: 'Came back', description: 'Played again on a later day', value: props.retentionFunnel.day1 },
    { key: 'day7', label: 'Stayed a week', description: 'Still played 7 or more days after joining', value: props.retentionFunnel.day7 },
    { key: 'day30', label: 'Stayed a month', description: 'Still played 30 or more days after joining', value: props.retentionFunnel.day30 },
])

const retentionWindows = [
    { key: 'day1', label: 'Days 1–7' },
    { key: 'day7', label: 'Days 7–13' },
    { key: 'day30', label: 'Days 30–36' },
] as const
type RetentionWindow = typeof retentionWindows[number]['key']

const cohortRows = computed(() => [
    ...props.cohorts.map(cohort => ({
        key: cohort.week,
        label: formatDate(`${cohort.week}T00:00:00`) ?? cohort.week,
        lead: [cohort.players.toLocaleString()],
        cells: retentionWindows.map(({ key }) => retentionCell(cohort[key], cohort.players)),
    })),
    {
        key: 'all',
        label: 'All weeks',
        lead: [sum(props.cohorts.map(cohort => cohort.players)).toLocaleString()],
        cells: retentionWindows.map(({ key }) => overallCell(key)),
    },
])
const hasCohorts = computed(() => props.cohorts.some(cohort => cohort.players > 0))

function sum(values: number[]): number {
    return values.reduce((total, value) => total + value, 0)
}

function retentionCell(returned: number | null, players: number): { value: number | null, label: string, title: string } {
    if (returned === null) {
        return { value: null, label: '—', title: 'Too early to tell' }
    }

    if (players === 0) {
        return { value: null, label: '—', title: 'Nobody joined' }
    }

    const percent = Math.round((returned / players) * 100)

    return { value: percent, label: `${percent}%`, title: `${returned.toLocaleString()} of ${players.toLocaleString()} players came back` }
}

/** Only weeks whose window has passed count, or recent players would look as if they left. */
function overallCell(key: RetentionWindow): ReturnType<typeof retentionCell> {
    const finished = props.cohorts.filter(cohort => cohort[key] !== null)

    return finished.length === 0
        ? retentionCell(null, 0)
        : retentionCell(sum(finished.map(cohort => cohort[key] ?? 0)), sum(finished.map(cohort => cohort.players)))
}

function applyFilters(): void {
    router.get(Routes.analyze.playerRetention, { ...filters }, {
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
</script>

<template>
    <div class="space-y-6">
        <Head title="Analyze Player Retention" />

        <PageHeader
            title="Player Retention"
            description="How many players are active, and whether they come back."
        />

        <ErrorAlert v-if="hasErrors" :errors="errors" />

        <AnalyticsFilterCard
            v-model:from="filters.from"
            v-model:to="filters.to"
            :applied-from="props.filters.from"
            :applied-to="props.filters.to"
            :is-loading="isLoading"
            :has-errors="hasErrors"
            @apply="applyFilters"
        />

        <div class="space-y-6 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" aria-label="Summary for the selected range">
                <StatTile
                    v-for="tile in tiles"
                    :key="tile.key"
                    :label="tile.label"
                    :value="tile.value"
                    :change="tile.change"
                    :direction="tile.direction"
                    up-is="good"
                    :comparison-label="comparisonLabel"
                />
            </section>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Active players</h2>
                    <p class="mt-1 text-sm text-muted">Different players online per {{ interval }}.</p>
                </div>
                <StackedColumnGraph
                    :series="chartSeries"
                    :columns="chartColumns"
                    unit="day"
                    :label="`Active players per ${interval}`"
                    empty-title="Nobody was online in this range"
                    empty-description="Try a longer date range."
                />
            </Card>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Do players have an account?</h2>
                    <p class="mt-1 text-sm text-muted">
                        Different players online in this range, and whether they have a linked account now.
                    </p>
                </div>
                <ProportionBar
                    :segments="accountSegments"
                    label="Players by whether they have a linked account"
                    :format-value="value => `${value.toLocaleString()} ${value === 1 ? 'player' : 'players'}`"
                    empty-message="Nobody was online in this range"
                />
            </Card>
        </div>

        <section class="space-y-4" aria-labelledby="recent-heading">
            <div>
                <h2 id="recent-heading" class="text-lg font-semibold text-foreground">Recent players</h2>
                <p class="mt-1 text-sm text-muted">These look back from today, so the date range does not apply here.</p>
            </div>

            <Card class="space-y-4">
                <div>
                    <h3 class="text-base font-semibold text-foreground">How long do new players stay?</h3>
                    <p class="mt-1 text-sm text-muted">
                        Players who joined in the last {{ cohorts.length }} weeks, and how long they kept playing in their first 36 days.
                        Weeks whose players have not all had 36 days yet are left out.
                    </p>
                </div>
                <FunnelChart v-if="retentionFunnel.players > 0" label="How long new players stay" :steps="funnelSteps" />
                <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                    Nobody who joined in these weeks has had 36 days yet.
                </p>
            </Card>

            <div class="grid items-start gap-4 xl:grid-cols-2">
                <Card class="min-w-0 space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-foreground">Do new players come back?</h3>
                        <p class="mt-1 text-sm text-muted">
                            Of the players who joined each week, the share who played again that many days after joining.
                            Players who joined before sessions were recorded are left out.
                        </p>
                    </div>
                    <HeatmapTable
                        v-if="hasCohorts"
                        label="Share of new players who came back, by the week they joined"
                        row-heading="Joined in week of"
                        :lead-columns="['New players']"
                        :columns="[...retentionWindows]"
                        :rows="cohortRows"
                        :maximum="100"
                    />
                    <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
                        Nobody joined in the last {{ cohorts.length }} weeks.
                    </p>
                </Card>

                <Card padding="none" class="min-w-0">
                    <div class="p-4">
                        <h3 class="text-base font-semibold text-foreground">Regulars who stopped playing</h3>
                        <p class="mt-1 text-sm text-muted">
                            Played on at least 5 days of a month, but not in the last 14 days. Banned players are left out.
                            <template v-if="lapsedRegulars.total > lapsedRegulars.players.length">
                                Showing {{ lapsedRegulars.players.length }} of {{ lapsedRegulars.total.toLocaleString() }}.
                            </template>
                        </p>
                    </div>
                    <Table
                        density="compact"
                        :empty="lapsedRegulars.players.length === 0"
                        empty-message="No regulars have stopped playing"
                        :columns="3"
                        :empty-icon="Icons.users"
                    >
                        <template #header>
                            <tr>
                                <TableHead>Player</TableHead>
                                <TableHead align="end">Days played</TableHead>
                                <TableHead align="end">Last played</TableHead>
                            </tr>
                        </template>
                        <TableRow v-for="player in lapsedRegulars.players" :key="player.id">
                            <TableCell>
                                <Link
                                    v-if="can('web.manage.players.view')"
                                    :href="Routes.manage.players.show(player.id)"
                                    class="font-medium text-foreground hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                                >
                                    {{ player.name ?? player.uuid }}
                                </Link>
                                <span v-else class="font-medium">{{ player.name ?? player.uuid }}</span>
                            </TableCell>
                            <TableCell align="end">{{ player.daysPlayed }}</TableCell>
                            <TableCell align="end"><RelativeTime :value="player.lastPlayedAt" /></TableCell>
                        </TableRow>
                    </Table>
                </Card>
            </div>
        </section>
    </div>
</template>
