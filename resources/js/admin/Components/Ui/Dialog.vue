<script setup lang="ts">
import { ref } from 'vue'

const dialog = ref<HTMLDialogElement>()

function open(): void {
    dialog.value?.showModal()
}

function close(): void {
    dialog.value?.close()
}

/** The dialog has no padding, so a click whose target is the dialog element itself landed on the backdrop. */
function closeOnBackdropClick(event: MouseEvent): void {
    if (event.target === dialog.value) {
        close()
    }
}

defineExpose({ open, close })
</script>

<template>
    <dialog
        ref="dialog"
        class="app-dialog m-auto max-h-[calc(100dvh-2rem)] w-[min(32rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-border bg-surface p-0 text-foreground shadow-xl"
        @click="closeOnBackdropClick"
    >
        <slot />
    </dialog>
</template>
