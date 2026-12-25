<script setup lang="ts">
import { provide, toRef, useAttrs, type Component } from 'vue'
import EmptyState from '../Ui/EmptyState.vue'
import { tableDensityKey, type TableDensity } from './tableDensity'

interface Props {
    density?: TableDensity,
    empty?: boolean,
    emptyMessage?: string,
    emptyDescription?: string,
    emptyIcon?: Component,
    columns?: number,
}

defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<Props>(), {
    density: 'default',
    empty: false,
    emptyMessage: 'No results found',
    emptyDescription: undefined,
    emptyIcon: undefined,
    columns: 1,
})

provide(tableDensityKey, toRef(props, 'density'))

const attrs = useAttrs()
</script>

<template>
    <div class="table-frame w-full overflow-x-auto border border-border-table">
        <table
            v-bind="attrs"
            class="w-full border-collapse text-left text-foreground"
            :class="density === 'compact' ? 'text-[13px]' : 'text-sm'"
        >
            <thead v-if="$slots.header" class="border-b border-border-table bg-surface-muted text-xs font-medium text-muted">
                <slot name="header" />
            </thead>
            <tbody class="divide-y divide-border-table">
                <tr v-if="empty">
                    <td :colspan="columns">
                        <slot name="empty">
                            <EmptyState :title="emptyMessage" :description="emptyDescription" :icon="emptyIcon" size="sm" />
                        </slot>
                    </td>
                </tr>
                <slot v-else />
            </tbody>
        </table>
    </div>
</template>
