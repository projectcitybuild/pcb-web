<script setup lang="ts">
import SharedBadge from './Badge.vue'

type Variant = 'default' | 'danger' | 'success' | 'warning' | 'info'

interface Props {
    variant?: Variant,
    dot?: boolean,
}

defineOptions({ inheritAttrs: false })

withDefaults(defineProps<Props>(), {
    variant: 'default',
    dot: false,
})
</script>

<template>
    <SharedBadge :variant="variant" :dot="dot" v-bind="$attrs">
        <slot />
    </SharedBadge>
</template>
