<script setup lang="ts">
withDefaults(defineProps<{ hoverable?: boolean, interactive?: boolean }>(), {
    hoverable: true,
    interactive: false,
})
</script>

<template>
    <tr
        :class="[
            hoverable ? 'transition-colors hover:bg-surface-muted/60' : '',
            interactive ? 'cursor-pointer focus-visible:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus' : '',
        ]"
    >
        <slot />
    </tr>
</template>
