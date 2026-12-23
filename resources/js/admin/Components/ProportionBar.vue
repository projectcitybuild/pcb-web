<script setup lang="ts">
import { computed } from 'vue'

/**
 * One bar split between a few parts of a whole. Every part is labelled below it with its share and value.
 */
type ProportionSegment = {
    key: string
    label: string
    value: number
    /** Background utility for the segment and its key, e.g. `bg-accent`. */
    barClass: string
}

const props = withDefaults(defineProps<{
    segments: ProportionSegment[]
    /** Accessible name for the chart. */
    label: string
    /** Formats the values. Defaults to a plain number. */
    formatValue?: (value: number) => string
    emptyMessage?: string
}>(), {
    formatValue: (value: number) => value.toLocaleString(),
    emptyMessage: 'Nothing to show',
})

const total = computed(() => props.segments.reduce((sum, segment) => sum + segment.value, 0))

function share(value: number): number {
    return (value / total.value) * 100
}
</script>

<template>
    <div v-if="total > 0" class="space-y-4">
        <div class="flex h-6 gap-0.5 overflow-hidden rounded-sm" aria-hidden="true">
            <template v-for="segment in segments" :key="segment.key">
                <div
                    v-if="segment.value > 0"
                    class="min-w-0.5"
                    :class="segment.barClass"
                    :style="{ width: `${share(segment.value)}%` }"
                    :title="`${segment.label}: ${formatValue(segment.value)}`"
                />
            </template>
        </div>
        <ul class="flex flex-wrap justify-between gap-x-8 gap-y-3" :aria-label="label">
            <li v-for="segment in segments" :key="segment.key">
                <span class="flex items-center gap-2 text-sm text-muted">
                    <span class="size-2.5 rounded-xs" :class="segment.barClass" aria-hidden="true" />
                    {{ segment.label }}
                </span>
                <span class="mt-1 block text-2xl font-semibold text-foreground">
                    {{ share(segment.value).toLocaleString(undefined, { maximumFractionDigits: 1 }) }}%
                </span>
                <span class="block text-sm text-muted">{{ formatValue(segment.value) }}</span>
            </li>
        </ul>
    </div>
    <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
        {{ emptyMessage }}
    </p>
</template>
