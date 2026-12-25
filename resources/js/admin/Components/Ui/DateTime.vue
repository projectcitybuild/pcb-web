<script setup lang="ts">
import { computed } from 'vue'
import { formatDateTime, formatDate, formatRelative } from '@/admin/Utilities/DateFormatter'

/**
 * A timestamp on a detail page: "19 Dec 2026, 10:34 PM", with the relative time on hover.
 * `relative` also prints it underneath, for summary rows such as Created / Last seen.
 */
interface Props {
    value?: string | null,
    /** Shown when there is no value, e.g. "Never". */
    fallback?: string,
    /** For calendar days without a meaningful time, e.g. a date of birth. */
    dateOnly?: boolean,
    relative?: boolean,
}

const props = withDefaults(defineProps<Props>(), {
    value: null,
    fallback: '—',
    dateOnly: false,
    relative: false,
})

const date = computed(() => {
    const parsed = props.value ? new Date(props.value) : null

    return parsed && !Number.isNaN(parsed.getTime()) ? parsed : null
})

const label = computed(() => props.dateOnly ? formatDate(date.value) : formatDateTime(date.value))
const relativeLabel = computed(() => formatRelative(date.value))
</script>

<template>
    <span v-if="date && relative" class="inline-flex flex-col">
        <time :datetime="date.toISOString()">{{ label }}</time>
        <span class="mt-0.5 text-xs font-normal text-muted">{{ relativeLabel }}</span>
    </span>
    <time v-else-if="date" :datetime="date.toISOString()" :title="relativeLabel ?? undefined">{{ label }}</time>
    <span v-else class="text-subtle">{{ fallback }}</span>
</template>
