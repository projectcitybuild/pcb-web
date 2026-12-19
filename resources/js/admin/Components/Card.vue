<script setup lang="ts">
import { computed, useAttrs } from 'vue'

/**
 * Surface variants:
 * - default: raised surface with a subtle shadow (the standard container)
 * - outlined: border only, sits on whatever is behind it
 * - elevated: raised surface with a stronger shadow, for content that should stand out
 * - muted: recessed surface for secondary content
 * - success / danger: standard surface with a status-coloured border
 * - warning: tinted callout surface
 */
type Variant = 'default' | 'outlined' | 'elevated' | 'muted' | 'success' | 'danger' | 'warning'
type Padding = 'none' | 'sm' | 'md' | 'lg'

interface Props {
    variant?: Variant,
    padding?: Padding,
    /** Clip children to the rounded corners. Defaults on for padding="none"; turn off when the card holds popovers. */
    clip?: boolean,
}

defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<Props>(), {
    variant: 'default',
    padding: 'md',
    clip: undefined,
})

const attrs = useAttrs()
const slots = defineSlots<{
    default?: () => unknown,
    header?: () => unknown,
    footer?: () => unknown,
}>()

const variantClasses: Record<Variant, string> = {
    default: 'border-border bg-surface shadow-xs',
    outlined: 'border-border bg-transparent',
    elevated: 'border-border bg-surface shadow-md',
    muted: 'border-border bg-surface-muted',
    success: 'border-success bg-surface shadow-xs',
    danger: 'border-danger bg-surface shadow-xs',
    warning: 'border-warning bg-warning-soft',
}

const paddingClasses: Record<Padding, string> = {
    none: 'p-0',
    sm: 'p-3',
    md: 'p-4',
    lg: 'p-6',
}

/** Tables and pagination rows bring their own frame; inside a card the card is the frame. */
const nestedFrameClasses = '[&_.table-frame]:border-0 [&_.pagination-end]:border-x-0 [&_.pagination-end]:border-b-0 [&_.pagination-spinner]:border-x-0 [&_.pagination-spinner]:border-b-0'

const cardClasses = computed(() => [
    'rounded-xl border',
    variantClasses[props.variant],
    paddingClasses[props.padding],
    (props.clip ?? props.padding === 'none') ? 'overflow-hidden' : '',
    props.padding === 'none' ? nestedFrameClasses : '',
])
</script>

<template>
    <div v-bind="attrs" :class="cardClasses">
        <header v-if="slots.header" class="mb-4 border-b border-border pb-3">
            <slot name="header" />
        </header>
        <slot />
        <footer v-if="slots.footer" class="mt-4 border-t border-border pt-3">
            <slot name="footer" />
        </footer>
    </div>
</template>
