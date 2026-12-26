<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import BarList from '@/admin/Components/Charts/BarList.vue'
import Card from '@/admin/Components/Ui/Card.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import HeatmapTable from '@/admin/Components/Charts/HeatmapTable.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ProportionBar from '@/admin/Components/Charts/ProportionBar.vue'
import StackedColumnGraph from '@/admin/Components/Charts/StackedColumnGraph.vue'
import StatTile from '@/admin/Components/Charts/StatTile.vue'
import { formatCents } from '@/admin/Utilities/MoneyFormatter'
import { percentChange, pointChange } from '@/admin/Utilities/PeriodComparison'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'
import { dayCount } from '@/admin/Areas/Analyze/days'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/Monetization/MonetizationDashboard']>()

const page = usePage()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const rangeDays = computed(() => dayCount(props.filters.from, props.filters.to))
const comparisonLabel = computed(() => rangeDays.value === 1 ? 'vs the day before' : `vs previous ${rangeDays.value} days`)

const tiles = computed(() => {
    const { current, previous } = props

    return [
        {
            label: 'Regulars who paid',
            value: percentLabel(current.payingRegulars, current.regulars),
            upIs: 'good',
            ...pointChange(percent(current.payingRegulars, current.regulars), percent(previous.payingRegulars, previous.regulars)),
        },
        {
            label: 'Active players who paid',
            value: percentLabel(current.payingPlayers, current.players),
            upIs: 'good',
            ...pointChange(percent(current.payingPlayers, current.players), percent(previous.payingPlayers, previous.players)),
        },
        {
            label: 'People who paid',
            value: current.payers.toLocaleString(),
            upIs: 'good',
            ...percentChange(current.payers, previous.payers),
        },
        {
            label: 'Money received, after refunds',
            value: formatCents(current.amountKept),
            upIs: 'good',
            ...percentChange(current.amountKept, previous.amountKept),
        },
        {
            label: 'Average per person who paid',
            value: current.amountPerPayer === null ? null : formatCents(current.amountPerPayer),
            upIs: 'good',
            ...percentChange(current.amountPerPayer, previous.amountPerPayer),
        },
        {
            label: 'Refunded or disputed',
            value: formatCents(current.amountReturned),
            upIs: 'bad',
            ...percentChange(current.amountReturned, previous.amountReturned),
        },
    ] as const
})

const regularSegments = computed(() => [
    { key: 'paidInRange', label: 'Paid in this range', value: props.regulars.paidInRange, barClass: 'bg-accent' },
    { key: 'paidBefore', label: 'Paid before, but not in this range', value: props.regulars.paidBefore, barClass: 'bg-accent/40' },
    { key: 'neverPaid', label: 'Never paid', value: props.regulars.neverPaid, barClass: 'bg-chart-context' },
    { key: 'notLinked', label: 'No linked account', value: props.regulars.notLinked, barClass: 'bg-chart-context/40' },
])

const frequencyColumns = [
    { key: 'donated', label: 'Donated' },
    { key: 'boughtCurrency', label: 'Bought currency' },
    { key: 'paid', label: 'Either' },
    { key: 'everPaid', label: 'Ever paid' },
] as const
const frequencyRows = computed(() => props.playFrequency.map(group => ({
    key: String(group.minDays),
    label: frequencyLabel(group.minDays, group.maxDays),
    lead: [group.players.toLocaleString()],
    cells: frequencyColumns.map(({ key }) => ({
        value: percent(group[key], group.players),
        label: percentLabel(group[key], group.players) ?? '—',
        title: group.players === 0 ? 'Nobody played this often' : `${group[key].toLocaleString()} of ${group.players.toLocaleString()} players`,
    })),
})))

const moneySeries = [
    { key: 'donations', label: 'Donations', fillClass: 'fill-accent', keyClass: 'bg-accent' },
    { key: 'currency', label: 'In-game currency', fillClass: 'fill-chart-context', keyClass: 'bg-chart-context' },
]
const moneyColumns = computed(() => props.timeline.map(({ start, donations, currency }) => ({
    timestamp: start,
    values: { donations: donations / 100, currency: currency / 100 },
})))

const payerSeries = [
    { key: 'returningPayers', label: 'Paid before', fillClass: 'fill-chart-context', keyClass: 'bg-chart-context' },
    { key: 'newPayers', label: 'First payment', fillClass: 'fill-accent', keyClass: 'bg-accent' },
]
const payerColumns = computed(() => props.timeline.map(({ start, newPayers, returningPayers }) => ({
    timestamp: start,
    values: { newPayers, returningPayers },
})))

const amountItems = computed(() => props.amounts.map(({ from, to, payers }) => ({
    key: String(from),
    label: to === null ? `${formatCents(from)} or more` : from === 0 ? `Less than ${formatCents(to)}` : `${formatCents(from)} to ${formatCents(to - 1)}`,
    value: payers,
})))

function percent(part: number, whole: number): number | null {
    return whole === 0 ? null : (part / whole) * 100
}

function percentLabel(part: number, whole: number): string | null {
    const value = percent(part, whole)

    return value === null ? null : `${value.toLocaleString(undefined, { maximumFractionDigits: 1 })}%`
}

function frequencyLabel(minDays: number, maxDays: number | null): string {
    if (maxDays === null) {
        return `Regulars (${minDays} or more days)`
    }

    return minDays === maxDays ? `${minDays} day` : `${minDays}–${maxDays} days`
}

function applyFilters(): void {
    router.get(Routes.analyze.monetization, { ...filters }, {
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
        <Head title="Analyze Monetization" />

        <PageHeader
            title="Monetization"
            description="Who donates or buys in-game currency, and how much."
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
                <StatTile v-for="tile in tiles" :key="tile.label" v-bind="tile" :comparison-label="comparisonLabel" />
            </section>

            <p v-if="anonymousPayments > 0" class="text-sm text-muted">
                {{ anonymousPayments.toLocaleString() }} {{ anonymousPayments === 1 ? 'payment has' : 'payments have' }} no account.
                The money is counted, but not who paid it.
            </p>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Do regulars pay?</h2>
                    <p class="mt-1 text-sm text-muted">
                        Regulars played on at least 5 of the 30 days up to the end of this range.
                    </p>
                </div>
                <ProportionBar
                    :segments="regularSegments"
                    label="Regulars by whether they paid"
                    :format-value="value => `${value.toLocaleString()} ${value === 1 ? 'player' : 'players'}`"
                    empty-message="Nobody played on 5 or more days"
                />
            </Card>

            <div class="grid items-start gap-4 xl:grid-cols-2">
                <Card class="min-w-0 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-foreground">Do players who play more pay more often?</h2>
                        <p class="mt-1 text-sm text-muted">
                            Players by how many days they played in the 30 days up to the end of this range, and the share who paid in this range.
                            "Ever paid" also counts earlier payments.
                        </p>
                    </div>
                    <HeatmapTable
                        label="Share of players who paid, by how often they play"
                        row-heading="Days played"
                        :lead-columns="['Players']"
                        :columns="[...frequencyColumns]"
                        :rows="frequencyRows"
                    />
                </Card>

                <Card class="min-w-0 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-foreground">How much do people pay?</h2>
                        <p class="mt-1 text-sm text-muted">The total for each person in this range, after refunds.</p>
                    </div>
                    <BarList
                        :items="current.payers === 0 ? [] : amountItems"
                        :total="current.payers"
                        label="People by how much they paid"
                        empty-message="Nobody paid in this range"
                    />
                </Card>
            </div>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">Money received</h2>
                    <p class="mt-1 text-sm text-muted">Per {{ interval }}, after refunds. A refund is taken off the day of the payment.</p>
                </div>
                <StackedColumnGraph
                    :series="moneySeries"
                    :columns="moneyColumns"
                    unit="day"
                    currency="USD"
                    :label="`Money received per ${interval}`"
                    empty-title="No money was received in this range"
                    empty-description="Try a longer date range."
                />
            </Card>

            <Card class="space-y-4">
                <div>
                    <h2 class="text-base font-semibold text-foreground">People who paid</h2>
                    <p class="mt-1 text-sm text-muted">Different people per {{ interval }}, and whether it was their first payment ever. Subscriptions count each time they renew.</p>
                </div>
                <StackedColumnGraph
                    :series="payerSeries"
                    :columns="payerColumns"
                    unit="day"
                    :label="`People who paid per ${interval}`"
                    empty-title="Nobody paid in this range"
                    empty-description="Try a longer date range."
                />
            </Card>
        </div>
    </div>
</template>
