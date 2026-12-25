<script setup lang="ts">
import { computed } from 'vue'
import useTheme from '@/admin/Composables/useTheme'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'

const { preference, cycleTheme } = useTheme()

/** Mirrors the cycle in useTheme: light → dark → automatic → light. */
const themeLabels = {
    light: { current: 'light', next: 'dark', icon: Icons.sun },
    dark: { current: 'dark', next: 'automatic', icon: Icons.moon },
    system: { current: 'automatic', next: 'light', icon: Icons.deviceDesktop },
}

const themeLabel = computed(() => themeLabels[preference.value])
const buttonLabel = computed(() => `Theme: ${themeLabel.value.current}. Switch to ${themeLabel.value.next} theme`)
</script>

<template>
    <button
        type="button"
        class="relative inline-flex size-10 items-center justify-center overflow-hidden rounded-md text-muted transition-colors hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
        :aria-label="buttonLabel"
        :title="buttonLabel"
        @click="cycleTheme"
    >
        <Transition name="theme-icon">
            <SvgIcon :key="preference" :svg="themeLabel.icon" class="absolute size-5" aria-hidden="true" />
        </Transition>
    </button>
</template>

<style scoped>
.theme-icon-enter-active,
.theme-icon-leave-active {
    transition: opacity var(--app-duration-base) var(--app-ease-out), transform var(--app-duration-base) var(--app-ease-out);
}

.theme-icon-enter-from {
    opacity: 0;
    transform: rotate(-90deg) scale(0.6);
}

.theme-icon-leave-to {
    opacity: 0;
    transform: rotate(90deg) scale(0.6);
}
</style>
