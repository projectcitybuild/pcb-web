<script setup lang="ts">
import { computed, provide, ref, useId } from 'vue'
import Card from '../Ui/Card.vue'
import Button from '../Ui/Button.vue'
import SvgIcon from '../Ui/SvgIcon.vue'
import { Icons } from '../Ui/SvgIcon.vue'
import { listTotalKey } from '../Table/listTotal'

interface Props {
    count?: number | null,
    from?: number | null,
    to?: number | null,
    total?: number | null,
    countLabel?: string,
    filterCount?: number,
}

const props = withDefaults(defineProps<Props>(), {
    filterCount: 0,
})

defineSlots<{
    controls?: () => unknown,
    filters?: () => unknown,
    default?: () => unknown,
    footer?: () => unknown,
}>()

const filtersExpanded = ref(false)
const reportedTotal = ref<number | null>(null)
provide(listTotalKey, reportedTotal)
const filterRegionId = `manage-list-filters-${useId()}`

const countText = computed(() => {
    if (props.count == null && props.from == null && props.to == null) {
        return null
    }

    const label = props.countLabel ?? ''
    const from = props.from ?? (props.count && props.count > 0 ? 1 : 0)
    const to = props.to ?? props.count ?? 0
    const total = reportedTotal.value ?? props.total ?? props.count

    if (total != null) {
        return `Showing ${from}-${to} of ${total} ${label}`.trim()
    }

    return `Showing ${from}-${to} ${label}`.trim()
})
</script>

<template>
    <Card
        padding="none"
    >
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface p-4">
            <p v-if="countText" class="text-sm text-muted" aria-live="polite">
                {{ countText }}
            </p>

            <div v-if="$slots.controls || $slots.filters" class="ml-auto flex flex-wrap items-center justify-end gap-2">
                <slot name="controls" />
                <Button
                    v-if="$slots.filters"
                    variant="outline"
                    :aria-expanded="filtersExpanded"
                    :aria-controls="filterRegionId"
                    :aria-label="filtersExpanded ? 'Hide filters' : 'Show filters'"
                    @click="filtersExpanded = !filtersExpanded"
                >
                    <SvgIcon :svg="Icons.filter" aria-hidden="true" />
                    <span>Filters</span>
                    <span
                        v-if="filterCount > 0"
                        class="inline-flex min-w-5 items-center justify-center rounded-full bg-primary px-1.5 py-0.5 text-xs font-semibold text-primary-foreground"
                        aria-hidden="true"
                    >
                        {{ filterCount }}
                    </span>
                    <span v-if="filterCount > 0" class="sr-only">{{ filterCount }} active</span>
                </Button>
            </div>
        </div>

        <div
            v-if="$slots.filters"
            :id="filterRegionId"
            :inert="!filtersExpanded"
            class="grid transition-[grid-template-rows] duration-base ease-out"
            :class="filtersExpanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
        >
            <div class="min-h-0 overflow-hidden">
                <div
                    class="border-b border-border bg-surface-muted p-4 transition-opacity duration-base"
                    :class="filtersExpanded ? 'opacity-100' : 'opacity-0'"
                >
                    <slot name="filters" />
                </div>
            </div>
        </div>

        <slot />

        <div v-if="$slots.footer" class="border-t border-border p-4">
            <slot name="footer" />
        </div>
    </Card>
</template>
