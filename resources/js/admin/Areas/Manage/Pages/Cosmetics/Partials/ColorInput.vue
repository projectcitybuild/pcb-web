<script setup lang="ts">
import { computed } from 'vue'
import Input from '@/admin/Components/Ui/Input.vue'

interface Props {
    id: string,
    label: string,
    error?: string,
}

const props = defineProps<Props>()
const color = defineModel<string>({ required: true })
const emit = defineEmits<{ change: [] }>()

/** The browser's picker shows black for a code that isn't complete. */
const pickerColor = computed(() => /^#[0-9a-f]{6}$/i.test(color.value) ? color.value.toLowerCase() : '#000000')

function pick(event: Event): void {
    color.value = (event.target as HTMLInputElement).value.toUpperCase()
}
</script>

<template>
    <div class="flex items-center gap-2">
        <input
            type="color"
            :value="pickerColor"
            :aria-label="`Pick ${props.label.toLowerCase()}`"
            class="h-10 w-12 shrink-0 cursor-pointer rounded-md border border-border-strong bg-surface p-1"
            @input="pick"
            @change="emit('change')"
        >
        <Input
            :id="props.id"
            v-model="color"
            :aria-label="props.label"
            :error="props.error"
            hide-feedback
            class="font-mono"
            placeholder="#RRGGBB"
            @change="emit('change')"
        />
    </div>
</template>
