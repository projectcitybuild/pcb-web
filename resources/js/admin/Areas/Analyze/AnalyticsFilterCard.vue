<script setup lang="ts" generic="Key extends string">
import { computed, ref, useId, useSlots, watch } from 'vue'
import Button from '@/admin/Components/Ui/Button.vue'
import Card from '@/admin/Components/Ui/Card.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import SvgIcon, { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import { formatDate } from '@/admin/Utilities/DateFormatter'
import { dayCount, utcDay } from './days'
import { filterFieldClasses, filterLabelClasses } from './filterStyles'

/**
 * The filters of an analytics page. The date range is always shown, and the fields are in a panel that collapses.
 * Fields besides the dates go in the default slot.
 */
const props = withDefaults(defineProps<{
    /** The dates that the page currently shows, as opposed to the edited ones in the models. */
    appliedFrom: string
    appliedTo: string
    /** The applied filters besides the dates, which stay visible while the panel is collapsed. */
    activeFilters?: Array<{ key: Key, label: string, value: string }>
    isLoading: boolean
    /** Opens the panel, because a rejected value has to be visible to be corrected. */
    hasErrors: boolean
}>(), {
    activeFilters: () => [],
})
const emit = defineEmits<{ apply: [], clear: [], remove: [key: Key] }>()
const from = defineModel<string>('from', { required: true })
const to = defineModel<string>('to', { required: true })

const slots = useSlots()
const panelId = `analytics-filters-${useId()}`
const isExpanded = ref(false)
const hasOtherFilters = computed(() => slots.default !== undefined)

const rangePresets = [
    { days: 1, label: 'Today' },
    { days: 7, label: '7 days' },
    { days: 30, label: '30 days' },
    { days: 90, label: '90 days' },
    { days: 365, label: '1 year' },
]

const activePresetDays = computed(() => props.appliedTo === utcDay(0) ? dayCount(props.appliedFrom, props.appliedTo) : null)
const rangeLabel = computed(() => {
    const firstDay = calendarDayLabel(props.appliedFrom)
    const lastDay = calendarDayLabel(props.appliedTo)

    return firstDay === lastDay ? firstDay : `${firstDay} – ${lastDay}`
})

watch(() => props.hasErrors, (isInvalid) => {
    if (isInvalid) {
        isExpanded.value = true
    }
}, { immediate: true })

function calendarDayLabel(day: string): string {
    return formatDate(new Date(`${day}T00:00:00`)) ?? day
}

function applyPreset(days: number): void {
    from.value = utcDay(days - 1)
    to.value = utcDay(0)
    emit('apply')
}
</script>

<template>
    <Card padding="none">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3 p-4">
            <div class="flex flex-wrap gap-1 rounded-lg bg-surface-muted p-1" role="group" aria-label="Date range presets">
                <button
                    v-for="preset in rangePresets"
                    :key="preset.days"
                    type="button"
                    :aria-pressed="activePresetDays === preset.days"
                    class="min-h-8 rounded-md px-2.5 text-sm font-medium transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus sm:px-3"
                    :class="activePresetDays === preset.days
                        ? 'bg-surface text-foreground shadow-xs'
                        : 'text-muted hover:text-foreground'"
                    @click="applyPreset(preset.days)"
                >
                    {{ preset.label }}
                </button>
            </div>
            <p class="text-sm text-muted">{{ rangeLabel }} (UTC)</p>

            <Button
                variant="outline"
                class="ml-auto"
                :aria-expanded="isExpanded"
                :aria-controls="panelId"
                :aria-label="isExpanded ? 'Hide filters' : 'Show filters'"
                @click="isExpanded = !isExpanded"
            >
                <SvgIcon :svg="Icons.filter" aria-hidden="true" />
                <span>Filters</span>
                <span
                    v-if="activeFilters.length > 0"
                    class="inline-flex min-w-5 items-center justify-center rounded-full bg-primary px-1.5 py-0.5 text-xs font-semibold text-primary-foreground"
                    aria-hidden="true"
                >
                    {{ activeFilters.length }}
                </span>
                <span v-if="activeFilters.length > 0" class="sr-only">{{ activeFilters.length }} active</span>
            </Button>
        </div>

        <ul v-if="activeFilters.length > 0" class="flex flex-wrap gap-2 px-4 pb-4" aria-label="Active filters">
            <li v-for="filter in activeFilters" :key="filter.key" class="max-w-full">
                <button
                    type="button"
                    class="inline-flex min-h-7 max-w-full items-center gap-1.5 rounded-full border border-border bg-surface-muted pl-3 pr-2 text-xs text-foreground transition-colors hover:bg-surface-hover focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    :aria-label="`Remove filter ${filter.label}: ${filter.value}`"
                    @click="emit('remove', filter.key)"
                >
                    <span class="text-muted">{{ filter.label }}</span>
                    <span class="truncate font-medium">{{ filter.value }}</span>
                    <SvgIcon :svg="Icons.close" class="size-3 shrink-0 text-muted" aria-hidden="true" />
                </button>
            </li>
        </ul>

        <div
            :id="panelId"
            :inert="!isExpanded"
            class="grid transition-[grid-template-rows] duration-base ease-out"
            :class="isExpanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
        >
            <div class="min-h-0 overflow-hidden">
                <form
                    class="space-y-4 border-t border-border bg-surface-muted p-4 transition-opacity duration-base"
                    :class="isExpanded ? 'opacity-100' : 'opacity-0'"
                    aria-label="Filters"
                    @submit.prevent="emit('apply')"
                >
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <label for="filter-from" :class="filterLabelClasses">
                            From
                            <input id="filter-from" v-model="from" type="date" :max="to" required :class="filterFieldClasses">
                        </label>
                        <label for="filter-to" :class="filterLabelClasses">
                            To
                            <input id="filter-to" v-model="to" type="date" :min="from" required :class="filterFieldClasses">
                        </label>
                        <slot />
                    </div>

                    <div class="flex flex-wrap justify-end gap-2">
                        <OutlinedButton v-if="hasOtherFilters" variant="secondary" :disabled="activeFilters.length === 0" @click="emit('clear')">
                            Clear filters
                        </OutlinedButton>
                        <OutlinedButton variant="secondary" type="submit" :disabled="isLoading">
                            Apply filters
                        </OutlinedButton>
                    </div>
                </form>
            </div>
        </div>
    </Card>
</template>
