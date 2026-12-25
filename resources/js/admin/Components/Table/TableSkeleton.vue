<script setup lang="ts">
import Skeleton from '../Ui/Skeleton.vue'

interface Props {
    rows?: number,
    columns?: number,
    label?: string,
}

const props = withDefaults(defineProps<Props>(), {
    rows: 8,
    columns: 5,
    label: 'Loading results',
})

/** Vary the bar widths so the placeholder reads as data rather than a grid of identical blocks. */
const cellWidths = ['w-3/4', 'w-1/2', 'w-2/3', 'w-5/12', 'w-7/12']

function cellWidth(row: number, column: number): string {
    return cellWidths[(row + column * 2) % cellWidths.length]
}
</script>

<template>
    <div role="status" :aria-label="props.label" class="table-frame w-full border border-border-table">
        <div class="grid gap-4 border-b border-border-table bg-surface-muted px-3 py-3" :style="{ gridTemplateColumns: `repeat(${props.columns}, minmax(0, 1fr))` }">
            <Skeleton v-for="column in props.columns" :key="column" class="h-2.5 w-16" />
        </div>
        <div
            v-for="row in props.rows"
            :key="row"
            class="grid items-center gap-4 border-b border-border-table px-3 py-4 last:border-b-0"
            :style="{ gridTemplateColumns: `repeat(${props.columns}, minmax(0, 1fr))`, opacity: 1 - (row - 1) / (props.rows * 1.4) }"
        >
            <Skeleton v-for="column in props.columns" :key="column" class="h-3" :class="cellWidth(row, column)" />
        </div>
        <span class="sr-only">{{ props.label }}…</span>
    </div>
</template>
