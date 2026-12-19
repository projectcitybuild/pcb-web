<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'

interface Props {
    href: string,
    status?: string | null,
    ariaLabel: string,
    allLabel?: string,
}

const props = withDefaults(defineProps<Props>(), {
    status: null,
    allLabel: 'All',
})

const filterOptions = computed(() => [
    { label: props.allLabel, value: null },
    { label: 'Open', value: 'open' },
    { label: 'Completed', value: 'completed' },
])

function hrefFor(value: string | null): string {
    return value === null ? props.href : `${props.href}?status=${value}`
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
            class="rounded-md border px-3 py-2 text-sm font-medium"
            :class="isActive(option.value)
                ? 'border-primary bg-primary-soft text-primary-active'
                : 'border-border bg-surface text-foreground hover:bg-surface-hover'"
        >
            {{ option.label }}
        </Link>
    </nav>
</template>
