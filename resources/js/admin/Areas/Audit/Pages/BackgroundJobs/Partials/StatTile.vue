<script setup lang="ts">
import { computed } from 'vue'
import Card from '../../../../../Components/Card.vue'

/**
 * One headline figure for the selected range, compared with the period before it.
 */
const props = defineProps<{
    label: string
    /** The formatted figure, or null when the range has no data for it. */
    value: string | null
    /** Signed change against the previous period, already formatted, e.g. "+12%". Null when there is nothing to compare. */
    change: string | null
    /** Which way the figure moved. */
    direction: 'up' | 'down' | 'flat'
    /** Whether a rise is good news, bad news, or neither. */
    upIs: 'good' | 'bad' | 'neutral'
    comparisonLabel: string
    /** Optional recent trend, oldest first. */
    trend?: number[]
}>()

const changeTone = computed(() => {
    if (props.direction === 'flat' || props.upIs === 'neutral') {
        return 'text-muted'
    }

    const isGood = (props.direction === 'up') === (props.upIs === 'good')

    return isGood ? 'text-success' : 'text-danger'
})
const changeSymbol = computed(() => ({ up: '↑', down: '↓', flat: '→' })[props.direction])

const sparkline = computed(() => {
    const values = props.trend ?? []

    if (values.length < 2) {
        return null
    }

    const width = 96
    const height = 28
    const maximum = Math.max(...values)
    const minimum = Math.min(...values)
    const spread = maximum - minimum || 1
    const points = values.map((value, index) => ({
        x: (index / (values.length - 1)) * (width - 4) + 2,
        y: height - 3 - ((value - minimum) / spread) * (height - 6),
    }))

    return {
        width,
        height,
        path: points.map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x.toFixed(1)} ${point.y.toFixed(1)}`).join(' '),
        end: points[points.length - 1],
    }
})
</script>

<template>
    <Card class="flex flex-col gap-1">
        <p class="text-sm text-muted">{{ label }}</p>
        <div class="flex items-end justify-between gap-3">
            <p class="text-2xl font-semibold text-foreground">{{ value ?? '—' }}</p>
            <svg
                v-if="sparkline"
                :width="sparkline.width"
                :height="sparkline.height"
                :viewBox="`0 0 ${sparkline.width} ${sparkline.height}`"
                class="shrink-0"
                aria-hidden="true"
            >
                <path :d="sparkline.path" fill="none" class="stroke-chart-context" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                <circle :cx="sparkline.end.x" :cy="sparkline.end.y" r="3" class="fill-accent stroke-surface" stroke-width="2" />
            </svg>
        </div>
        <p class="text-xs text-muted">
            <template v-if="change !== null">
                <span class="font-medium" :class="changeTone">
                    <span aria-hidden="true">{{ changeSymbol }}</span> {{ change }}
                </span>
                {{ comparisonLabel }}
            </template>
            <template v-else>No data in the previous period</template>
        </p>
    </Card>
</template>
