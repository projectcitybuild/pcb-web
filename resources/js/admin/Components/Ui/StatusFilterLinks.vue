<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

interface StatusOption {
    label: string,
    value: string,
}

interface Props {
    href: string,
    status?: string | null,
    ariaLabel: string,
    allLabel?: string,
    /** The statuses to offer after "All". Defaults to Open and Completed. */
    options?: StatusOption[],
    /** Other filters to keep when switching status. */
    query?: Record<string, string>,
}

const props = withDefaults(defineProps<Props>(), {
    status: null,
    allLabel: 'All',
    options: () => [
        { label: 'Open', value: 'open' },
        { label: 'Completed', value: 'completed' },
    ],
    query: () => ({}),
})

const filterOptions = computed(() => [
    { label: props.allLabel, value: null },
    ...props.options,
])

function hrefFor(value: string | null): string {
    const query = new URLSearchParams(Object.entries(props.query).filter(([key, item]) => key !== 'status' && item !== ''))

    if (value !== null) {
        query.set('status', value)
    }

    const queryString = query.toString()

    return queryString === '' ? props.href : `${props.href}?${queryString}`
}

function isActive(value: string | null): boolean {
    return (props.status || null) === value
}
</script>

<template>
    <nav :aria-label="ariaLabel" class="flex flex-wrap gap-2">
        <Link
            prefetch
            v-for="option in filterOptions"
            :key="option.label"
            :href="hrefFor(option.value)"
            :aria-current="isActive(option.value) ? 'page' : undefined"
            class="rounded-md border px-3 py-2 text-sm font-medium"
            :class="isActive(option.value)
                ? 'border-primary bg-primary-soft text-primary-active'
                : 'border-border bg-surface text-foreground hover:bg-surface-hover'"
        >
            {{ option.label }}
        </Link>
    </nav>
</template>
