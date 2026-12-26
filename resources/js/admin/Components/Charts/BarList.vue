<script setup lang="ts">
import { computed } from 'vue'

/**
 * Horizontal bars that rank categories by a count or an amount. Each bar shows its value and its share of the total.
 */
type BarListItem = {
    key: string
    label: string
    value: number
}

const props = withDefaults(defineProps<{
    items: BarListItem[]
    /** What the shares are a percentage of. */
    total: number
    /** Accessible name for the list. */
    label: string
    /** Formats the values. Defaults to a plain number. */
    formatValue?: (value: number) => string
    emptyMessage?: string
    /** Makes each bar a button. */
    onSelect?: (key: string) => void
    /** Describes what selecting a bar does, e.g. "Filter by". */
    selectLabel?: string
}>(), {
    formatValue: (value: number) => value.toLocaleString(),
    emptyMessage: 'Nothing to show',
    onSelect: undefined,
    selectLabel: 'Select',
})

const largestValue = computed(() => Math.max(1, ...props.items.map(item => item.value)))

function shareLabel(value: number): string {
    if (props.total === 0) {
        return '0%'
    }

    const share = (value / props.total) * 100

    return share > 0 && share < 1 ? '<1%' : `${Math.round(share)}%`
}
</script>

<template>
    <ul v-if="items.length > 0" class="space-y-1" :aria-label="label">
        <li v-for="item in items" :key="item.key">
            <component
                :is="onSelect ? 'button' : 'div'"
                :type="onSelect ? 'button' : undefined"
                :title="onSelect ? `${selectLabel} ${item.label}` : undefined"
                class="block w-full rounded-md px-2 py-1.5 text-left"
                :class="onSelect ? 'transition-colors hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus' : ''"
                @click="onSelect?.(item.key)"
            >
                <span class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate font-medium text-foreground">{{ item.label }}</span>
                    <span class="shrink-0 tabular-nums text-foreground">
                        {{ formatValue(item.value) }}
                        <span class="inline-block w-10 text-right text-xs text-muted">{{ shareLabel(item.value) }}</span>
                    </span>
                </span>
                <span class="mt-1.5 block h-2" aria-hidden="true">
                    <span
                        class="block h-full rounded-r-sm bg-accent"
                        :class="item.value > 0 ? 'min-w-0.5' : ''"
                        :style="{ width: `${(item.value / largestValue) * 100}%` }"
                    />
                </span>
            </component>
        </li>
    </ul>
    <p v-else class="rounded-lg border border-dashed border-border p-6 text-center text-sm text-muted">
        {{ emptyMessage }}
    </p>
</template>
