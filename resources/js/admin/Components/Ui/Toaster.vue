<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import ToastItem from './ToastItem.vue'
import useToast from '@/admin/Composables/useToast'

const page = usePage()
const { toasts, success, dismiss } = useToast()

/**
 * The server flashes `success` into the shared props after a write. Announce it once per real visit:
 * partial reloads (polling, deferred props) merge the previous props back in and history visits
 * restore old props, so neither should repeat the message.
 */
let currentVisitIsPartial = false

function announceFlashedSuccess(message: unknown): void {
    if (typeof message === 'string' && message !== '') {
        success(message)
    }
}

const removeStartListener = router.on('start', event => {
    currentVisitIsPartial = event.detail.visit.only.length > 0 || event.detail.visit.except.length > 0
})

const removeSuccessListener = router.on('success', event => {
    if (!currentVisitIsPartial) {
        announceFlashedSuccess(event.detail.page.props.success)
    }
})

onMounted(() => announceFlashedSuccess(page.props.success))

onBeforeUnmount(() => {
    removeStartListener()
    removeSuccessListener()
})
</script>

<template>
    <div
        aria-live="polite"
        class="pointer-events-none fixed inset-x-4 bottom-4 z-[110] sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-[22rem]"
    >
        <TransitionGroup name="app-toast" tag="div" class="relative flex flex-col gap-2">
            <ToastItem
                v-for="toast in toasts"
                :key="toast.id"
                :toast="toast"
                @dismiss="dismiss"
            />
        </TransitionGroup>
    </div>
</template>
