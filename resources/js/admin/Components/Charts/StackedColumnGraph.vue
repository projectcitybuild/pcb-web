<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { formatDate, formatDateTime } from '@/admin/Utilities/DateFormatter'

/**
 * Columns over time, each split into stacked series from the baseline up (first series at the bottom).
 * Hover or arrow-key through columns for a tooltip listing every series; a table view carries the same numbers.
 */
type GraphSeries = {
    key: string
    label: string
    /** SVG fill utility for the marks, e.g. `fill-chart-critical`. */
    fillClass: string
    /** Background utility for the legend and tooltip keys, e.g. `bg-chart-critical`. */
    keyClass: string
}
type GraphColumn = {
    /** An ISO 8601 moment, or a calendar day (yyyy-MM-dd) when the graph's unit is `day`. */
    timestamp: string
    values: Record<string, number>
}

const props = withDefaults(defineProps<{
    series: GraphSeries[]
    columns: GraphColumn[]
    /** Accessible name for the chart. */
    label: string
    /** Whether each column starts at a moment or at a calendar day, which reads the same in every timezone. */
    unit?: 'moment' | 'day'
    /** An ISO 4217 code when the values are money, in whole units such as dollars. */
    currency?: string
    emptyTitle?: string
    emptyDescription?: string
}>(), {
    unit: 'moment',
    currency: undefined,
    emptyTitle: 'Nothing to show',
    emptyDescription: '',
})

const height = 240
const maximumColumnWidth = 24
const segmentGap = 2
const cornerRadius = 4
const maximumTickCount = 4

const container = ref<HTMLElement>()
const width = ref(720)
const activeIndex = ref<number | null>(null)
const isTableVisible = ref(false)
let resizeObserver: ResizeObserver | undefined

onMounted(() => {
    if (!container.value) {
        return
    }

    width.value = container.value.clientWidth || width.value
    resizeObserver = new ResizeObserver(([entry]) => {
        width.value = Math.max(320, entry.contentRect.width)
    })
    resizeObserver.observe(container.value)
})

onBeforeUnmount(() => resizeObserver?.disconnect())

function columnDate(timestamp: string): Date {
    // Without a time, a date string is read as UTC, which is the day before in the Americas.
    return new Date(props.unit === 'day' ? `${timestamp}T00:00:00` : timestamp)
}

function columnLabel(timestamp: string): string | null {
    const date = columnDate(timestamp)

    return props.unit === 'day' ? formatDate(date) : formatDateTime(date)
}

const plot = computed(() => ({ left: 44, right: width.value - 8, top: 12, bottom: height - 28 }))
const plotHeight = computed(() => plot.value.bottom - plot.value.top)
const slotWidth = computed(() => (plot.value.right - plot.value.left) / Math.max(1, props.columns.length))
const columnWidth = computed(() => Math.max(1, Math.min(maximumColumnWidth, slotWidth.value - segmentGap)))

const columnTotals = computed(() => props.columns.map(column => props.series
    .reduce((total, series) => total + (column.values[series.key] ?? 0), 0)))
const hasData = computed(() => columnTotals.value.some(total => total > 0))

/**
 * Round a step up to 1, 2 or 5 times a power of ten, never below 1, since the graph plots counts and whole units of money.
 */
function niceStep(rawStep: number): number {
    if (rawStep <= 1) {
        return 1
    }

    const magnitude = 10 ** Math.floor(Math.log10(rawStep))
    const fraction = rawStep / magnitude
    const niceFraction = fraction <= 1 ? 1 : fraction <= 2 ? 2 : fraction <= 5 ? 5 : 10

    return niceFraction * magnitude
}

const axis = computed(() => {
    const maximumTotal = Math.max(1, ...columnTotals.value)
    const step = niceStep(maximumTotal / maximumTickCount)
    const tickCount = Math.ceil(maximumTotal / step)

    return { step, tickCount, maximum: step * tickCount }
})

const currencyOptions = computed<Intl.NumberFormatOptions>(() => props.currency
    ? { style: 'currency', currency: props.currency, currencyDisplay: 'narrowSymbol', trailingZeroDisplay: 'stripIfInteger' }
    : {})
const valueFormatter = computed(() => new Intl.NumberFormat(undefined, currencyOptions.value))
const numberFormatter = computed(() => new Intl.NumberFormat(undefined, {
    ...currencyOptions.value,
    ...(axis.value.maximum >= 10_000 ? { notation: 'compact' } : {}),
}))

const gridLines = computed(() => Array.from({ length: axis.value.tickCount + 1 }, (_, index) => ({
    y: plot.value.top + plotHeight.value * (index / axis.value.tickCount),
    label: numberFormatter.value.format(axis.value.step * (axis.value.tickCount - index)),
})))

function columnX(index: number): number {
    return plot.value.left + index * slotWidth.value + (slotWidth.value - columnWidth.value) / 2
}

/** A rectangle with only its top corners rounded, so every column sits square on the baseline. */
function roundedTopPath(x: number, y: number, segmentWidth: number, segmentHeight: number): string {
    const radius = Math.min(cornerRadius, segmentWidth / 2, segmentHeight)

    return [
        `M ${x} ${y + segmentHeight}`,
        `L ${x} ${y + radius}`,
        `Q ${x} ${y} ${x + radius} ${y}`,
        `L ${x + segmentWidth - radius} ${y}`,
        `Q ${x + segmentWidth} ${y} ${x + segmentWidth} ${y + radius}`,
        `L ${x + segmentWidth} ${y + segmentHeight}`,
        'Z',
    ].join(' ')
}

const columnShapes = computed(() => props.columns.map((column, index) => {
    const visibleSeries = props.series.filter(series => (column.values[series.key] ?? 0) > 0)
    let cursor = plot.value.bottom

    const segments = visibleSeries.map((series, position) => {
        const value = column.values[series.key] ?? 0
        // Keep a lone failure visible even beside thousands of successes.
        const fullHeight = Math.max(segmentGap + 1, (value / axis.value.maximum) * plotHeight.value)
        const top = cursor - fullHeight
        // The surface gap is carved from the base of every segment above the first.
        const segmentHeight = position === 0 ? fullHeight : Math.max(1, fullHeight - segmentGap)
        const isTop = position === visibleSeries.length - 1
        cursor = top

        return {
            key: series.key,
            fillClass: series.fillClass,
            path: isTop
                ? roundedTopPath(columnX(index), top, columnWidth.value, segmentHeight)
                : `M ${columnX(index)} ${top} h ${columnWidth.value} v ${segmentHeight} h ${-columnWidth.value} Z`,
        }
    })

    return { timestamp: column.timestamp, segments }
}))

const spansSeveralDays = computed(() => {
    const first = props.columns[0]?.timestamp
    const last = props.columns[props.columns.length - 1]?.timestamp

    return props.unit === 'day'
        || (Boolean(first && last) && columnDate(last).getTime() - columnDate(first).getTime() > 2 * 86_400_000)
})
const tickFormatter = computed(() => new Intl.DateTimeFormat(undefined, spansSeveralDays.value
    ? { month: 'short', day: 'numeric' }
    : { hour: 'numeric', minute: '2-digit' }))
const xTicks = computed(() => {
    const lastIndex = props.columns.length - 1

    if (lastIndex < 0) {
        return []
    }

    return Array.from(new Set([0, 0.25, 0.5, 0.75, 1].map(fraction => Math.round(lastIndex * fraction))))
        .map(index => ({
            x: plot.value.left + index * slotWidth.value + slotWidth.value / 2,
            label: tickFormatter.value.format(columnDate(props.columns[index].timestamp)),
            anchor: index === 0 ? 'start' : index === lastIndex ? 'end' : 'middle',
        }))
})

const activeColumn = computed(() => {
    if (activeIndex.value === null) {
        return null
    }

    const column = props.columns[activeIndex.value]

    if (!column) {
        return null
    }

    const centre = plot.value.left + activeIndex.value * slotWidth.value + slotWidth.value / 2

    return {
        timestamp: columnLabel(column.timestamp),
        total: columnTotals.value[activeIndex.value],
        rows: [...props.series].reverse().map(series => ({
            key: series.key,
            label: series.label,
            keyClass: series.keyClass,
            value: column.values[series.key] ?? 0,
        })),
        bandX: plot.value.left + activeIndex.value * slotWidth.value,
        // Keep the tooltip inside the chart: flip to the left of the column past the midpoint.
        tooltipStyle: centre > width.value / 2
            ? { right: `${width.value - centre + 12}px` }
            : { left: `${centre + 12}px` },
    }
})

const activeAnnouncement = computed(() => activeColumn.value
    ? `${activeColumn.value.timestamp}: ${activeColumn.value.rows.map(row => `${valueFormatter.value.format(row.value)} ${row.label.toLowerCase()}`).join(', ')}`
    : '')

function activateFromPointer(event: PointerEvent): void {
    const bounds = (event.currentTarget as SVGElement).getBoundingClientRect()
    const index = Math.floor((event.clientX - bounds.left - plot.value.left) / slotWidth.value)

    activeIndex.value = index >= 0 && index < props.columns.length ? index : null
}

function lastColumnWithData(): number {
    const index = columnTotals.value.findLastIndex(total => total > 0)

    return index === -1 ? props.columns.length - 1 : index
}

function moveActiveColumn(event: KeyboardEvent): void {
    const lastIndex = props.columns.length - 1
    const current = activeIndex.value ?? lastColumnWithData()
    const next = {
        ArrowLeft: current - 1,
        ArrowRight: current + 1,
        Home: 0,
        End: lastIndex,
    }[event.key]

    if (next === undefined) {
        return
    }

    event.preventDefault()
    activeIndex.value = Math.min(lastIndex, Math.max(0, next))
}

const tableRows = computed(() => props.columns
    .map((column, index) => ({ column, total: columnTotals.value[index] }))
    .filter(row => row.total > 0)
    .reverse())
</script>

<template>
    <div class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <ul v-if="series.length > 1" class="flex flex-wrap items-center gap-4 text-sm text-muted" aria-label="Legend">
                <li v-for="item in [...series].reverse()" :key="item.key" class="inline-flex items-center gap-2">
                    <span class="size-2.5 rounded-xs" :class="item.keyClass" aria-hidden="true" />
                    {{ item.label }}
                </li>
            </ul>
            <button
                v-if="hasData"
                type="button"
                class="ml-auto rounded-md px-2 py-1 text-sm font-medium text-muted hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                :aria-expanded="isTableVisible"
                @click="isTableVisible = !isTableVisible"
            >
                {{ isTableVisible ? 'Hide table' : 'Show as table' }}
            </button>
        </div>

        <div ref="container" class="relative">
            <div
                v-if="!hasData"
                class="flex flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-border px-6 text-center"
                :style="{ height: `${height}px` }"
            >
                <h3 class="font-medium text-foreground">{{ emptyTitle }}</h3>
                <p v-if="emptyDescription" class="max-w-md text-sm text-muted">{{ emptyDescription }}</p>
            </div>

            <template v-else>
                <div
                    class="rounded-md focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    role="group"
                    tabindex="0"
                    :aria-label="`${label}. Use the left and right arrow keys to read each column.`"
                    @focus="activeIndex ??= lastColumnWithData()"
                    @blur="activeIndex = null"
                    @keydown="moveActiveColumn"
                >
                    <svg
                        :width="width"
                        :height="height"
                        :viewBox="`0 0 ${width} ${height}`"
                        class="block select-none"
                        aria-hidden="true"
                        @pointermove="activateFromPointer"
                        @pointerleave="activeIndex = null"
                    >
                        <g class="text-border">
                            <line
                                v-for="line in gridLines"
                                :key="line.y"
                                :x1="plot.left"
                                :x2="plot.right"
                                :y1="line.y"
                                :y2="line.y"
                                stroke="currentColor"
                                stroke-width="1"
                                shape-rendering="crispEdges"
                            />
                        </g>
                        <g class="fill-current text-[11px] tabular-nums text-muted">
                            <text v-for="line in gridLines" :key="`label-${line.y}`" :x="plot.left - 8" :y="line.y + 4" text-anchor="end">
                                {{ line.label }}
                            </text>
                            <text v-for="tick in xTicks" :key="`tick-${tick.x}`" :x="tick.x" :y="height - 6" :text-anchor="tick.anchor">
                                {{ tick.label }}
                            </text>
                        </g>

                        <rect
                            v-if="activeColumn"
                            :x="activeColumn.bandX"
                            :y="plot.top"
                            :width="slotWidth"
                            :height="plotHeight"
                            class="fill-surface-muted"
                        />

                        <g
                            v-for="(column, index) in columnShapes"
                            :key="column.timestamp"
                            class="transition-opacity duration-100"
                            :class="activeIndex !== null && activeIndex !== index ? 'opacity-50' : ''"
                        >
                            <path v-for="segment in column.segments" :key="segment.key" :d="segment.path" :class="segment.fillClass" />
                        </g>
                    </svg>
                </div>

                <div
                    v-if="activeColumn"
                    class="pointer-events-none absolute top-2 z-10 min-w-40 rounded-md border border-border bg-surface px-3 py-2 text-sm shadow-sm"
                    :style="activeColumn.tooltipStyle"
                    aria-hidden="true"
                >
                    <p class="text-xs text-muted">{{ activeColumn.timestamp }}</p>
                    <ul class="mt-1.5 space-y-1">
                        <li v-for="row in activeColumn.rows" :key="row.key" class="flex items-center gap-2">
                            <span class="h-0.5 w-3 rounded-full" :class="row.keyClass" />
                            <span class="font-semibold tabular-nums text-foreground">{{ valueFormatter.format(row.value) }}</span>
                            <span class="text-muted">{{ row.label }}</span>
                        </li>
                    </ul>
                </div>

                <p class="sr-only" aria-live="polite">{{ activeAnnouncement }}</p>
            </template>
        </div>

        <div v-if="isTableVisible && hasData" class="max-h-80 overflow-y-auto rounded-md border border-border">
            <table class="w-full text-sm">
                <caption class="sr-only">{{ label }}. Periods with no activity are omitted.</caption>
                <thead class="sticky top-0 bg-surface-muted text-xs text-muted">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-left font-medium">Period starting</th>
                        <th v-for="item in series" :key="item.key" scope="col" class="px-3 py-2 text-right font-medium">{{ item.label }}</th>
                        <th v-if="series.length > 1" scope="col" class="px-3 py-2 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="row in tableRows" :key="row.column.timestamp">
                        <th scope="row" class="px-3 py-2 text-left font-normal text-foreground">{{ columnLabel(row.column.timestamp) }}</th>
                        <td v-for="item in series" :key="item.key" class="px-3 py-2 text-right tabular-nums">
                            {{ valueFormatter.format(row.column.values[item.key] ?? 0) }}
                        </td>
                        <td v-if="series.length > 1" class="px-3 py-2 text-right font-medium tabular-nums">{{ valueFormatter.format(row.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
