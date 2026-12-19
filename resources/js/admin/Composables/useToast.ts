import { readonly, ref } from 'vue'

export type ToastVariant = 'success' | 'error' | 'info'

export interface Toast {
    id: number,
    variant: ToastVariant,
    message: string,
    /** Milliseconds before the toast dismisses itself. */
    duration: number,
}

const defaultDurations: Record<ToastVariant, number> = {
    success: 5000,
    info: 5000,
    error: 8000,
}

/** Keep the stack short: older toasts make way for new ones. */
const maxVisibleToasts = 4

const toasts = ref<Toast[]>([])
let nextToastId = 1

function show(variant: ToastVariant, message: string, duration = defaultDurations[variant]): number {
    const id = nextToastId++

    toasts.value = [...toasts.value, { id, variant, message, duration }].slice(-maxVisibleToasts)

    return id
}

function dismiss(id: number): void {
    toasts.value = toasts.value.filter(toast => toast.id !== id)
}

/**
 * App-wide toast notifications. State is module-level so any component can raise a toast
 * and the single <Toaster> in the admin layout renders it.
 */
export default function useToast() {
    return {
        toasts: readonly(toasts),
        success: (message: string, duration?: number) => show('success', message, duration),
        error: (message: string, duration?: number) => show('error', message, duration),
        info: (message: string, duration?: number) => show('info', message, duration),
        dismiss,
    }
}
