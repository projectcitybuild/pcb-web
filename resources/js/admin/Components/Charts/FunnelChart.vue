<script setup lang="ts">
import { computed } from 'vue'

/**
 * A funnel of steps, widest at the first. Every step must be a part of the step before it, or the shares are wrong.
 */
type FunnelStep = {
    key: string
    label: string
    description?: string
    /** More detail under the description. */
    note?: string
    value: number
}

const props = defineProps<{
    steps: FunnelStep[]
    /** Accessible name for the list of steps. */
    label: string
}>()

const rows = computed(() => {
    const first = props.steps[0]?.value ?? 0

    return props.steps.map((step, index) => {
        const next = props.steps[index + 1]
        const width = widthPercent(step.value, first)
        const lost = next === undefined ? 0 : step.value - next.value

        return {
            ...step,
            width,
            share: shareLabel(step.value, first),
            taper: next === undefined ? null : taper(width, widthPercent(next.value, first)),
            lost,
            lostShare: shareLabel(lost, step.value),
        }
    })
})

/** A step with only a few players is still visible. */
function widthPercent(value: number, first: number): number {
    return value <= 0 || first <= 0 ? 0 : Math.max(0.5, (value / first) * 100)
}

/** Joins the bottom corners of one step to the top corners of the next. */
function taper(from: number, to: number): string {
    return `polygon(${50 - from / 2}% 0, ${50 + from / 2}% 0, ${50 + to / 2}% 100%, ${50 - to / 2}% 100%)`
}

function shareLabel(part: number, whole: number): string {
    const share = whole <= 0 ? 0 : (part / whole) * 100

    if (share > 0 && share < 1) {
        return '<1%'
    }

    return share > 99 && share < 100 ? '>99%' : `${Math.round(share)}%`
}
</script>

<template>
    <ol :aria-label="label">
        <li
            v-for="row in rows"
            :key="row.key"
            class="grid grid-cols-[6.5rem_minmax(0,1fr)_5rem] gap-x-3 sm:grid-cols-[14rem_minmax(0,1fr)_10rem] sm:gap-x-6"
        >
            <div class="pb-4 pt-2.5 text-sm">
                <p class="font-medium text-foreground">{{ row.label }}</p>
                <p v-if="row.description" class="mt-0.5 text-xs text-muted">{{ row.description }}</p>
                <p v-if="row.note" class="mt-0.5 text-xs text-muted">{{ row.note }}</p>
            </div>

            <div class="flex flex-col" aria-hidden="true">
                <div class="mx-auto h-10 shrink-0 bg-accent" :style="{ width: `${row.width}%` }" />
                <div v-if="row.taper" class="min-h-10 flex-1 bg-accent/25" :style="{ clipPath: row.taper }" />
            </div>

            <div class="pb-4 text-sm tabular-nums">
                <p class="flex h-10 items-center gap-2">
                    <span class="font-semibold text-foreground">{{ row.value.toLocaleString() }}</span>
                    <span class="text-muted">{{ row.share }}</span>
                </p>
                <p v-if="row.lost > 0" class="mt-1 text-xs text-muted">
                    {{ row.lost.toLocaleString() }} stopped here ({{ row.lostShare }})
                </p>
            </div>
        </li>
    </ol>
</template>
