<script setup lang="ts">
import { computed } from 'vue'
import { differenceInCalendarDays, format as formatDate, formatDistanceToNow } from 'date-fns'
import { format } from '../Utilities/DateFormatter'

interface Props {
    value?: string | null,
    /** Shown when there is no value. */
    fallback?: string,
}

const props = withDefaults(defineProps<Props>(), {
    value: null,
    fallback: '—',
})

/** Within a month either side, "3 days ago" / "in 2 hours" reads fastest; beyond that a short date is more precise. */
const RELATIVE_WINDOW_DAYS = 30

const date = computed(() => props.value ? new Date(props.value) : null)

const label = computed(() => {
    if (!date.value) {
        return props.fallback
    }

    return Math.abs(differenceInCalendarDays(date.value, new Date())) <= RELATIVE_WINDOW_DAYS
        ? formatDistanceToNow(date.value, { addSuffix: true })
        : formatDate(date.value, 'd MMM yyyy')
})
</script>

<template>
    <time v-if="date" :datetime="value ?? undefined" :title="format(value) ?? undefined" class="whitespace-nowrap">
        {{ label }}
    </time>
    <span v-else class="text-subtle">{{ fallback }}</span>
</template>
