<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import SvgIcon from './SvgIcon.vue'
import { Icons } from '../Components/SvgIcon.vue'
import type { Toast } from '../Composables/useToast'

const props = defineProps<{
    toast: Toast,
}>()

const emit = defineEmits<{
    dismiss: [id: number],
}>()

const variantStyles = {
    success: { icon: Icons.check, iconClasses: 'bg-success-soft text-success', barClasses: 'bg-success' },
    error: { icon: Icons.alert, iconClasses: 'bg-danger-soft text-danger', barClasses: 'bg-danger' },
    info: { icon: Icons.info, iconClasses: 'bg-info-soft text-info', barClasses: 'bg-info' },
}

const style = computed(() => variantStyles[props.toast.variant])
const isPaused = ref(false)
let remaining = props.toast.duration
let startedAt = 0
let timer: number | undefined

function startTimer(): void {
    startedAt = Date.now()
    timer = window.setTimeout(() => emit('dismiss', props.toast.id), remaining)
}

/** Hovering or focusing the toast keeps it on screen so it can be read or dismissed. */
function pause(): void {
    if (isPaused.value) {
        return
    }

    isPaused.value = true
    window.clearTimeout(timer)
    remaining -= Date.now() - startedAt
}

function resume(): void {
    if (!isPaused.value) {
        return
    }

    isPaused.value = false
    startTimer()
}

onMounted(startTimer)
onBeforeUnmount(() => window.clearTimeout(timer))
</script>

<template>
    <div
        :role="toast.variant === 'error' ? 'alert' : 'status'"
        class="pointer-events-auto relative flex w-full items-start gap-3 overflow-hidden rounded-xl border border-border bg-surface p-3.5 pr-11 text-foreground shadow-lg"
        @mouseenter="pause"
        @mouseleave="resume"
        @focusin="pause"
        @focusout="resume"
    >
        <span class="flex size-7 shrink-0 items-center justify-center rounded-full" :class="style.iconClasses" aria-hidden="true">
            <SvgIcon :svg="style.icon" class="size-4" />
        </span>

        <p class="min-w-0 flex-1 break-words pt-1 text-sm font-medium leading-5">
            {{ toast.message }}
        </p>

        <button
            type="button"
            class="absolute right-2 top-2 inline-flex size-8 items-center justify-center rounded-md text-subtle transition-colors hover:bg-surface-hover hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            aria-label="Dismiss notification"
            @click="emit('dismiss', toast.id)"
        >
            <SvgIcon :svg="Icons.close" class="size-4" aria-hidden="true" />
        </button>

        <span
            class="toast-countdown absolute bottom-0 left-0 h-0.5 w-full origin-left opacity-60"
            :class="style.barClasses"
            :style="{ animationDuration: `${toast.duration}ms`, animationPlayState: isPaused ? 'paused' : 'running' }"
            aria-hidden="true"
        />
    </div>
</template>

<style scoped>
.toast-countdown {
    animation-name: toast-countdown;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}

@keyframes toast-countdown {
    from {
        transform: scaleX(1);
    }

    to {
        transform: scaleX(0);
    }
}
</style>
