<script setup lang="ts">
import SharedCard from './Card.vue'

type Variant = 'default' | 'outlined' | 'elevated' | 'muted' | 'success' | 'danger' | 'warning'
type Padding = 'none' | 'sm' | 'md' | 'lg'

interface Props {
    variant?: Variant,
    padding?: Padding,
    clip?: boolean,
}

defineOptions({ inheritAttrs: false })

withDefaults(defineProps<Props>(), {
    variant: 'default',
    padding: 'md',
    clip: undefined,
})
</script>

<template>
    <SharedCard :variant="variant" :padding="padding" :clip="clip" v-bind="$attrs">
        <template v-if="$slots.header" #header>
            <slot name="header" />
        </template>
        <slot />
        <template v-if="$slots.footer" #footer>
            <slot name="footer" />
        </template>
    </SharedCard>
</template>
