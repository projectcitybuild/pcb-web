<script setup lang="ts">
import { computed } from 'vue'
import { differenceInCalendarDays } from 'date-fns'
import { formatDateTime, formatDate, formatRelative } from '@/admin/Utilities/DateFormatter'

/**
 * A timestamp in a table, list or feed: "3 days ago" within a month, "19 Dec 2026" after that.
 * The exact date and time shows on hover.
 */
interface Props {
    value?: string | null,
    /** Shown when there is no value, e.g. "Never". */
    fallback?: string,
}

const props = withDefaults(defineProps<Props>(), {
    value: null,
    fallback: '—',
})

/** Within a month either side, "3 days ago" / "in 2 hours" reads fastest; beyond that a date is more precise. */
const RELATIVE_WINDOW_DAYS = 30

const date = computed(() => {
    const parsed = props.value ? new Date(props.value) : null

    return parsed && !Number.isNaN(parsed.getTime()) ? parsed : null
})

const label = computed(() => {
    if (!date.value) {
        return props.fallback
    }

    return Math.abs(differenceInCalendarDays(date.value, new Date())) <= RELATIVE_WINDOW_DAYS
        ? formatRelative(date.value)
        : formatDate(date.value)
})
</script>

<template>
    <time v-if="date" :datetime="date.toISOString()" :title="formatDateTime(date) ?? undefined" class="whitespace-nowrap">
        {{ label }}
    </time>
    <span v-else class="text-subtle">{{ fallback }}</span>
</template>
