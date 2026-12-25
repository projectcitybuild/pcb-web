<script setup lang="ts">
import StackedColumnGraph from '../../../../resources/js/admin/Components/Charts/StackedColumnGraph.vue'

const props = defineProps<{ empty?: boolean }>()

const series = [
    { key: 'succeeded', label: 'Successful', fillClass: 'fill-chart-context', keyClass: 'bg-chart-context' },
    { key: 'failed', label: 'Failed', fillClass: 'fill-chart-critical', keyClass: 'bg-chart-critical' },
]
const totals = [[120, 0], [340, 12], [0, 0], [510, 1], [280, 90], [60, 4], [430, 0]]
const columns = totals.map(([succeeded, failed], index) => ({
    timestamp: `2026-01-${String(index + 9).padStart(2, '0')}`,
    values: { succeeded, failed },
}))
</script>

<template>
    <StackedColumnGraph
        :series="series"
        :columns="props.empty ? [] : columns"
        label="Job runs"
        unit="day"
        empty-title="No runs"
        empty-description="Runs show here after the first job."
    />
</template>
