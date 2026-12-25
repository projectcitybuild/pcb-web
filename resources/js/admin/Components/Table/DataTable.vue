<script setup lang="ts" generic="T">
import { useSlots, type Component } from 'vue'
import type { TableSortDirection } from '@/admin/Composables/useTableSorting'
import RelativeTime from '../Ui/RelativeTime.vue'
import Table from './Table.vue'
import TableCell from './TableCell.vue'
import TableHead from './TableHead.vue'
import TableRow from './TableRow.vue'

interface Field {
    key: string,
    label: string,
    sortable?: boolean,
    sortKey?: string,
    /** "datetime" renders an ISO timestamp as relative time with the exact time on hover. */
    type?: 'text' | 'datetime',
    /** Shown in place of an empty datetime, e.g. "Never" for a ban without an expiry. */
    emptyLabel?: string,
}

interface Props {
    fields: Field[],
    rows: T[],
    showIndex?: boolean,
    onSelect?: (row: T) => void,
    sort?: string | null,
    direction?: TableSortDirection | null,
    onSort?: (key: string) => void,
    emptyMessage?: string,
    emptyDescription?: string,
    /** Represents the kind of record listed, e.g. the section's sidebar icon. */
    emptyIcon: Component,
}
const props = withDefaults(defineProps<Props>(), {
    showIndex: false,
    emptyMessage: undefined,
    emptyDescription: undefined,
})

function getValue(obj: any, path: string) {
    return path.split('.').reduce((acc, part) => acc?.[part], obj)
}

/** Key rows by their id so Vue keeps row state (focus, checkboxes) attached when rows are re-sorted or prepended. */
function rowKey(row: T, index: number): PropertyKey {
    const id = (row as { id?: unknown } | null)?.id

    return typeof id === 'string' || typeof id === 'number' ? id : index
}

function selectWithKeyboard(event: KeyboardEvent, row: T): void {
    if (event.target !== event.currentTarget) {
        return
    }

    event.preventDefault()
    props.onSelect?.(row)
}

const slots = useSlots()
</script>

<template>
    <Table
        density="compact"
        :empty="props.rows.length === 0"
        :empty-message="props.emptyMessage"
        :empty-description="props.emptyDescription"
        :empty-icon="props.emptyIcon"
        :columns="props.fields.length + (props.showIndex ? 1 : 0) + (slots.actions ? 1 : 0)"
    >
        <template #header>
            <TableRow :hoverable="false">
                <TableHead v-if="props.showIndex">#</TableHead>
                <TableHead
                    v-for="field in props.fields"
                    :key="field.key"
                    :sortable="props.onSort !== undefined && field.sortable !== false"
                    :sort-direction="props.sort === (field.sortKey ?? field.key) ? props.direction : null"
                    @sort="props.onSort?.(field.sortKey ?? field.key)"
                >
                    <slot :name="`header-${field.key}`">{{ field.label }}</slot>
                </TableHead>
                <TableHead v-if="slots.actions" align="end">Actions</TableHead>
            </TableRow>
        </template>

        <TableRow
            v-for="(row, index) in props.rows"
            :key="rowKey(row, index)"
            :interactive="props.onSelect !== undefined"
            :tabindex="props.onSelect ? 0 : undefined"
            @click="props.onSelect?.(row)"
            @keydown.enter="props.onSelect && selectWithKeyboard($event, row)"
            @keydown.space="props.onSelect && selectWithKeyboard($event, row)"
        >
            <TableCell v-if="props.showIndex" class="text-subtle">
                #{{ index + 1 }}
            </TableCell>

            <TableCell v-for="field in props.fields" :key="field.key" class="whitespace-nowrap">
                <template v-if="slots[field.key]">
                    <slot :name="field.key" :item="row" />
                </template>
                <RelativeTime v-else-if="field.type === 'datetime'" :value="getValue(row, field.key)" :fallback="field.emptyLabel" />
                <span v-else>
                    {{ getValue(row, field.key) }}
                </span>
            </TableCell>

            <TableCell v-if="slots.actions" align="end">
                <slot name="actions" :item="row" />
            </TableCell>
        </TableRow>
    </Table>
</template>
