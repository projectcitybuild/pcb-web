<script setup lang="ts">
import type { Component } from 'vue'
import { IconInbox } from '@tabler/icons-vue'

interface Props {
    title: string,
    description?: string,
    icon?: Component,
    size?: 'sm' | 'md',
}

withDefaults(defineProps<Props>(), {
    description: undefined,
    icon: () => IconInbox,
    size: 'md',
})
</script>

<template>
    <div class="flex flex-col items-center px-6 text-center" :class="size === 'sm' ? 'py-10' : 'py-14'">
        <span
            class="flex items-center justify-center rounded-full bg-surface-muted text-subtle ring-8 ring-surface-muted/40"
            :class="size === 'sm' ? 'size-10' : 'size-12'"
            aria-hidden="true"
        >
            <component :is="icon" :size="size === 'sm' ? 20 : 24" :stroke-width="1.75" />
        </span>
        <!-- The compact size sits inside tables, where a heading would clutter the page outline. -->
        <component :is="size === 'sm' ? 'p' : 'h2'" class="mt-4 text-sm font-semibold text-foreground">
            {{ title }}
        </component>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-muted">
            {{ description }}
        </p>
        <div v-if="$slots.actions" class="mt-5">
            <slot name="actions" />
        </div>
    </div>
</template>
