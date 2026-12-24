<script setup lang="ts">
import { ref, useId } from 'vue'
import Dialog from './Dialog.vue'
import SvgIcon from './SvgIcon.vue'
import { Icons } from '../Components/SvgIcon.vue'
import FilledButton from './FilledButton.vue'
import OutlinedButton from './OutlinedButton.vue'

interface Props {
    title?: string,
    message: string,
    onConfirm: () => void,
    confirmTitle?: string,
    confirmVariant?: 'primary' | 'danger',
}

withDefaults(defineProps<Props>(), {
    title: 'Are you sure?',
    confirmTitle: 'Continue',
    confirmVariant: 'danger',
})

const dialog = ref<InstanceType<typeof Dialog>>()
const id = useId()

function open(): void {
    dialog.value?.open()
}

function close(): void {
    dialog.value?.close()
}

defineExpose({ open, close })
</script>

<template>
    <Dialog
        ref="dialog"
        role="alertdialog"
        :aria-labelledby="`${id}-title`"
        :aria-describedby="`${id}-description`"
    >
        <div class="flex gap-4 p-6 sm:p-7">
            <span
                class="flex size-11 shrink-0 items-center justify-center rounded-full"
                :class="confirmVariant === 'danger' ? 'bg-danger-soft text-danger' : 'bg-surface-muted text-foreground'"
                aria-hidden="true"
            >
                <SvgIcon :svg="confirmVariant === 'danger' ? Icons.alert : Icons.info" class="size-5" />
            </span>

            <div class="min-w-0 pt-1">
                <h2 :id="`${id}-title`" class="text-base font-semibold text-foreground">
                    {{ title }}
                </h2>

                <p :id="`${id}-description`" class="mt-2 break-words text-sm leading-6 text-muted">
                    {{ message }}
                </p>

                <slot />
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-border bg-surface-muted px-6 py-4 sm:flex-row sm:justify-end sm:px-7">
            <OutlinedButton variant="secondary" @click="close">
                Cancel
            </OutlinedButton>

            <FilledButton :variant="confirmVariant" @click="onConfirm">
                {{ confirmTitle }}
            </FilledButton>
        </div>
    </Dialog>
</template>
