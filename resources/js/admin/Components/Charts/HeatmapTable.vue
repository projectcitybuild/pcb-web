<script setup lang="ts">
import { computed } from 'vue'

/**
 * A table whose cells are shaded by their value, darkest at the maximum. Cells show their label, or only the shade
 * when `compact`, in which case the label is on hover and for screen readers.
 */
type HeatmapCell = {
    /** Null when there is no data, which is not the same as zero. */
    value: number | null
    label: string
    /** More detail, shown on hover. Defaults to the label. */
    title?: string
}
type HeatmapRow = {
    key: string
    label: string
    /** Unshaded text next to the row label, one per lead column. */
    lead?: string[]
    cells: HeatmapCell[]
}

const props = withDefaults(defineProps<{
    /** Accessible name for the table. */
    label: string
    /** Heading of the row labels. */
    rowHeading: string
    leadColumns?: string[]
    columns: Array<{ key: string, label: string }>
    rows: HeatmapRow[]
    /** The value with the darkest shade. Defaults to the largest value. */
    maximum?: number
    compact?: boolean
}>(), {
    leadColumns: () => [],
    maximum: undefined,
    compact: false,
})

/** The text stays readable on the darkest shade in both themes. */
const maximumShadePercent = computed(() => props.compact ? 100 : 45)

const darkestValue = computed(() => props.maximum
    ?? Math.max(0, ...props.rows.flatMap(row => row.cells.map(cell => cell.value ?? 0))))

function shade(value: number | null): Record<string, string> | undefined {
    if (value === null || value <= 0 || darkestValue.value <= 0) {
        return undefined
    }

    const percent = Math.max(4, Math.min(1, value / darkestValue.value) * maximumShadePercent.value)

    return { backgroundColor: `color-mix(in srgb, var(--app-color-accent) ${percent.toFixed(1)}%, var(--app-color-surface-muted))` }
}
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full border-separate text-sm" :class="compact ? 'min-w-160 table-fixed border-spacing-0.5' : 'border-spacing-1'">
            <caption class="sr-only">{{ label }}</caption>
            <thead class="text-xs text-muted">
                <tr>
                    <th scope="col" class="px-2 py-1 text-left font-medium" :class="compact ? 'w-14' : ''">
                        <span :class="compact ? 'sr-only' : ''">{{ rowHeading }}</span>
                    </th>
                    <th v-for="column in leadColumns" :key="column" scope="col" class="px-2 py-1 text-right font-medium">{{ column }}</th>
                    <th v-for="column in columns" :key="column.key" scope="col" class="py-1 text-center font-medium tabular-nums">{{ column.label }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.key">
                    <th scope="row" class="whitespace-nowrap px-2 py-1 text-left font-normal text-foreground">{{ row.label }}</th>
                    <td v-for="(text, index) in row.lead ?? []" :key="index" class="px-2 py-1 text-right tabular-nums text-foreground">{{ text }}</td>
                    <td
                        v-for="(cell, index) in row.cells"
                        :key="columns[index].key"
                        class="rounded-sm text-center tabular-nums"
                        :class="[
                            compact ? 'h-7' : 'px-2 py-1.5',
                            cell.value === null ? 'border border-dashed border-border text-muted' : 'bg-surface-muted text-foreground',
                        ]"
                        :style="shade(cell.value)"
                        :title="cell.title ?? cell.label"
                    >
                        <span :class="compact ? 'sr-only' : ''">{{ cell.label }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
