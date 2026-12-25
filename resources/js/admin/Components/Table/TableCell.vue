<script setup lang="ts">
import { inject, ref } from 'vue'
import { tableDensityKey, type TableDensity } from './tableDensity'

type Align = 'start' | 'center' | 'end'

withDefaults(defineProps<{ align?: Align }>(), {
    align: 'start',
})

const density = inject(tableDensityKey, ref<TableDensity>('default'))

const alignClasses: Record<Align, string> = {
    start: 'text-left',
    center: 'text-center',
    end: 'text-right',
}
</script>

<template>
    <td class="px-4" :class="[alignClasses[align], density === 'compact' ? 'py-2.5' : 'py-3.5']">
        <slot />
    </td>
</template>
