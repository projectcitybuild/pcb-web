<script setup lang="ts">
import { computed, useAttrs } from 'vue'
import { getButtonClasses, type ButtonSize, type ButtonVariant } from './buttonStyles'

type ButtonType = 'button' | 'submit' | 'reset'

interface Props {
    variant?: ButtonVariant,
    size?: ButtonSize,
    type?: ButtonType,
    disabled?: boolean,
    loading?: boolean,
    iconOnly?: boolean,
}

defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<Props>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
    loading: false,
    iconOnly: false,
})

const attrs = useAttrs()

const isDisabled = computed(() => props.disabled || props.loading)
const buttonClasses = computed(() => getButtonClasses(props.variant, props.size, props.iconOnly))
</script>

<template>
    <button
        v-bind="attrs"
        :type="type"
        :disabled="isDisabled"
        :aria-busy="loading ? 'true' : undefined"
        :class="buttonClasses"
    >
        <span
            class="inline-flex items-center justify-center gap-2 transition-opacity duration-fast"
            :class="loading ? 'opacity-0' : 'opacity-100'"
        >
            <span v-if="$slots.leading" class="inline-flex shrink-0" aria-hidden="true">
                <slot name="leading" />
            </span>
            <slot />
            <span v-if="$slots.trailing" class="inline-flex shrink-0" aria-hidden="true">
                <slot name="trailing" />
            </span>
        </span>
        <Transition name="app-fade">
            <span v-if="loading" class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                <span class="size-4 animate-spin rounded-full border-2 border-current border-r-transparent" />
            </span>
        </Transition>
    </button>
</template>
