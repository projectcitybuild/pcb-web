<script setup lang="ts">
import Skeleton from './Skeleton.vue'

interface Props {
    items?: number,
    label?: string,
}

const props = withDefaults(defineProps<Props>(), {
    items: 3,
    label: 'Loading results',
})
</script>

<template>
    <div role="status" :aria-label="props.label" class="grid gap-4">
        <div
            v-for="item in props.items"
            :key="item"
            class="rounded-xl border border-border bg-surface p-4 shadow-xs"
            :style="{ opacity: 1 - (item - 1) / (props.items * 1.6) }"
        >
            <div class="flex items-center gap-3">
                <Skeleton class="size-10 shrink-0 rounded-full" />
                <div class="grid flex-1 gap-2">
                    <Skeleton class="h-3.5 w-40" />
                    <Skeleton class="h-3 w-56 max-w-full" />
                </div>
                <Skeleton class="hidden h-3 w-28 sm:block" />
            </div>
            <Skeleton class="mt-4 h-20 w-full rounded-lg" />
        </div>
        <span class="sr-only">{{ props.label }}…</span>
    </div>
</template>
