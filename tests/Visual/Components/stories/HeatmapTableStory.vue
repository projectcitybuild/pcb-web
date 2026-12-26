<script setup lang="ts">
import HeatmapTable from '../../../../resources/js/admin/Components/Charts/HeatmapTable.vue'

const windows = [{ key: 'day1', label: 'Days 1–7' }, { key: 'day7', label: 'Days 7–13' }]
const cohorts = [
    { key: 'a', label: '1 Jun 2026', lead: ['14'], cells: [cell(100), cell(33)] },
    { key: 'b', label: '8 Jun 2026', lead: ['3'], cells: [cell(50), cell(0)] },
    { key: 'c', label: '15 Jun 2026', lead: ['120'], cells: [cell(1), cell(null)] },
]
const hours = Array.from({ length: 24 }, (_, hour) => ({ key: String(hour), label: String(hour).padStart(2, '0') }))
const days = ['Mon', 'Tue'].map((label, day) => ({
    key: label,
    label,
    cells: hours.map((_, hour) => ({ value: day === 1 && hour > 20 ? null : hour, label: `${hour} players` })),
}))

function cell(value: number | null): { value: number | null, label: string } {
    return { value, label: value === null ? '—' : `${value}%` }
}
</script>

<template>
    <div class="grid gap-6">
        <HeatmapTable label="Retention" row-heading="Joined in week of" :lead-columns="['New players']" :columns="windows" :rows="cohorts" :maximum="100" />
        <HeatmapTable label="Busy hours" row-heading="Day" :columns="hours" :rows="days" compact />
    </div>
</template>
