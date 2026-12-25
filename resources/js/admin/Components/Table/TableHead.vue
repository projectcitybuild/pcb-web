<script setup lang="ts">
import { inject, ref } from 'vue'
import { IconChevronDown, IconChevronUp, IconSelector } from '@tabler/icons-vue'
import type { TableSortDirection } from '@/admin/Composables/useTableSorting'
import { tableDensityKey, type TableDensity } from './tableDensity'

type Align = 'start' | 'center' | 'end'

withDefaults(defineProps<{ align?: Align, sortable?: boolean, sortDirection?: TableSortDirection | null }>(), {
    align: 'start',
    sortable: false,
    sortDirection: null,
})

const emit = defineEmits(['sort'])
const density = inject(tableDensityKey, ref<TableDensity>('default'))

const alignClasses: Record<Align, string> = {
    start: 'text-left',
    center: 'text-center',
    end: 'text-right',
}
</script>

<template>
    <th
        scope="col"
        class="whitespace-nowrap px-4 font-medium"
        :class="[alignClasses[align], density === 'compact' ? 'py-2' : 'py-2.5']"
        :aria-sort="sortDirection === 'asc' ? 'ascending' : sortDirection === 'desc' ? 'descending' : 'none'"
    >
        <button
            v-if="sortable"
            type="button"
            class="group -mx-1 inline-flex items-center gap-1 rounded px-1 text-inherit transition-colors hover:text-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            :class="sortDirection ? 'text-foreground' : ''"
            @click="emit('sort')"
        >
            <slot />
            <IconChevronUp v-if="sortDirection === 'asc'" :size="14" aria-hidden="true" />
            <IconChevronDown v-else-if="sortDirection === 'desc'" :size="14" aria-hidden="true" />
            <IconSelector v-else :size="14" class="opacity-40 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100" aria-hidden="true" />
        </button>
        <slot v-else />
    </th>
</template>
