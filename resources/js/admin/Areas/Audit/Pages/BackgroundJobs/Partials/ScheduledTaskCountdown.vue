<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * Ticks once a second on its own, so the surrounding dashboard does not re-render with it.
 */
const props = defineProps<{
    secondsUntilNextRun: number,
    /** When the server measured `secondsUntilNextRun`. */
    measuredAt: string,
}>()

const now = ref(Date.now())
let timer: number | undefined

const label = computed(() => {
    const elapsedSeconds = Math.floor((now.value - new Date(props.measuredAt).getTime()) / 1000)
    const seconds = Math.max(0, props.secondsUntilNextRun - elapsedSeconds)

    if (seconds === 0) {
        return 'due now'
    }

    const days = Math.floor(seconds / 86_400)
    const hours = Math.floor((seconds % 86_400) / 3_600)
    const minutes = Math.floor((seconds % 3_600) / 60)
    const remainingSeconds = seconds % 60
    const duration = days > 0
        ? `${days}d ${hours}h`
        : hours > 0
            ? `${hours}h ${minutes}m`
            : minutes > 0
                ? `${minutes}m ${remainingSeconds}s`
                : `${remainingSeconds}s`

    return `in ${duration}`
})

onMounted(() => {
    timer = window.setInterval(() => {
        now.value = Date.now()
    }, 1000)
})

onBeforeUnmount(() => {
    if (timer) {
        clearInterval(timer)
    }
})
</script>

<template>
    <span class="tabular-nums">{{ label }}</span>
</template>
