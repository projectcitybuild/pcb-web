<script setup lang='ts'>
import { VueDatePicker } from '@vuepic/vue-datepicker'
import '@vuepic/vue-datepicker/dist/main.css'
import useTheme from '@/admin/Composables/useTheme'

defineProps<{ ariaInvalid?: boolean | 'true' | 'false' }>()

const model = defineModel<Date | null>()
const { isDark } = useTheme()
</script>

<style>
:root {
    --dp-border-radius: 8px;
}
</style>

<template>
    <VueDatePicker
        auto-apply
        :dark="isDark"
        :input-attrs="{ state: ariaInvalid === true || ariaInvalid === 'true' ? false : undefined }"
        v-model="model"
    />
</template>
