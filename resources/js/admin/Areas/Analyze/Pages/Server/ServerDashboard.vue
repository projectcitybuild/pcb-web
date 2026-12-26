<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import BarList from '@/admin/Components/Charts/BarList.vue'
import Card from '@/admin/Components/Ui/Card.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import HeatmapTable from '@/admin/Components/Charts/HeatmapTable.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import ProportionBar from '@/admin/Components/Charts/ProportionBar.vue'
import StackedColumnGraph from '@/admin/Components/Charts/StackedColumnGraph.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import { formatPlayTime, formatWeekdayTime } from '@/admin/Utilities/DateFormatter'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/Server/ServerDashboard']>()

const page = usePage()
const { can } = usePermissions()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const chartSeries = [
    { key: 'players', label: 'Players online', fillClass: 'fill-accent', keyClass: 'bg-accent' },
]
const chartColumns = computed(() => props.timeline.map(bucket => ({
    timestamp: bucket.start,
    values: { players: bucket.players },
})))

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
const hourColumns = Array.from({ length: 24 }, (_, hour) => ({ key: String(hour), label: String(hour).padStart(2, '0') }))
const hasBusyHours = computed(() => props.busyHours.some(hours => hours.some(players => players !== null && players > 0)))
const busyHourRows = computed(() => props.busyHours.map((hours, day) => ({
    key: weekdays[day],
    label: weekdays[day],
    cells: hours.map((players, hour) => {
        const label = players === null ? 'Not in this range' : `${players.toLocaleString()} players on average`

        return { value: players, label, title: `${weekdays[day]} ${hourColumns[hour].label}:00 UTC (${localTime(day, hour)} for you): ${label}` }
    }),
})))

/** An hour of the week in the reader's timezone, with the offset that it has now. */
function localTime(day: number, hour: number): string {
    const moment = new Date()
    moment.setUTCDate(moment.getUTCDate() - (moment.getUTCDay() + 6) % 7 + day)
    moment.setUTCHours(hour, 0, 0, 0)

    return formatWeekdayTime(moment) ?? ''
}

const hasUnnamedWorlds = computed(() => props.worldPlayTime.worlds.some(world => world.name === null))
const worldBars = computed(() => {
    const bars = props.worldPlayTime.worlds.map(world => ({
        key: world.uuid,
        label: world.name ?? `Unnamed world (${world.uuid.slice(0, 8)})`,
        value: world.seconds,
    }))

    return props.worldPlayTime.otherSeconds > 0
        ? [...bars, { key: 'other', label: 'All other worlds', value: props.worldPlayTime.otherSeconds }]
        : bars
})

const gameModeSegments = computed(() => [
    { key: 'survival', label: 'Survival', value: props.gameModePlayTime.survivalSeconds, barClass: 'bg-chart-context' },
    { key: 'creative', label: 'Creative', value: props.gameModePlayTime.creativeSeconds, barClass: 'bg-accent' },
])

function applyFilters(): void {
    router.get(Routes.analyze.server, { ...filters }, {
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
        <Head title="Analyze Server" />

        <PageHeader
            title="Server"
            description="How many players are online, and how they spend their time."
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

        <Card class="space-y-4 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <div>
                <h2 class="text-base font-semibold text-foreground">Players online</h2>
                <p class="mt-1 text-sm text-muted">
                    The most players online at once per {{ interval }}.
                    Peak {{ peak.toLocaleString() }}, average {{ average.toLocaleString() }}.
                </p>
            </div>
            <StackedColumnGraph
                :series="chartSeries"
                :columns="chartColumns"
                :unit="interval === 'hour' ? 'moment' : 'day'"
                :label="`Most players online at once per ${interval}`"
                empty-title="Nobody was online in this range"
                empty-description="Try a longer date range."
            />
        </Card>

        <Card v-if="hasBusyHours" class="space-y-4 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <div>
                <h2 class="text-base font-semibold text-foreground">Busy hours</h2>
                <p class="mt-1 text-sm text-muted">
                    The average number of players online in each hour of the week, in UTC. Stronger colors are busier.
                    Hover over an hour for its numbers and your local time.
                </p>
            </div>
            <HeatmapTable
                label="Average players online per hour of the week, in UTC"
                row-heading="Day"
                :columns="hourColumns"
                :rows="busyHourRows"
                compact
            />
        </Card>

        <section class="space-y-4" aria-labelledby="playtime-heading">
            <div>
                <h2 id="playtime-heading" class="text-lg font-semibold text-foreground">All-time playtime</h2>
                <p class="mt-1 text-sm text-muted">
                    Playtime is recorded as a running total without dates, so the date range does not apply here.
                </p>
            </div>

            <div class="grid items-start gap-4 xl:grid-cols-2">
                <Card class="space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-foreground">Worlds</h3>
                            <p class="mt-1 text-sm text-muted">Where players spend their time.</p>
                        </div>
                        <Link
                            v-if="hasUnnamedWorlds && can('web.manage.worlds.edit')"
                            prefetch
                            :href="Routes.manage.worlds.list"
                            class="text-sm font-medium text-primary hover:underline focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                        >
                            Name worlds
                        </Link>
                    </div>
                    <BarList
                        :items="worldBars"
                        :total="worldPlayTime.totalSeconds"
                        :format-value="formatPlayTime"
                        label="Playtime per world"
                        empty-message="No playtime recorded yet."
                    />
                </Card>

                <Card class="space-y-4">
                    <div>
                        <h3 class="text-base font-semibold text-foreground">Survival vs Creative</h3>
                        <p class="mt-1 text-sm text-muted">Playtime in the two main game modes. Adventure and spectator are left out.</p>
                    </div>
                    <ProportionBar
                        :segments="gameModeSegments"
                        :format-value="formatPlayTime"
                        label="Playtime in survival and creative"
                        empty-message="No playtime recorded yet."
                    />
                </Card>
            </div>
        </section>
    </div>
</template>
