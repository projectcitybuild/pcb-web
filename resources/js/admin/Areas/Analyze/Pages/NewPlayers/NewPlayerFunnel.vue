<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import Card from '@/admin/Components/Ui/Card.vue'
import EmptyState from '@/admin/Components/Ui/EmptyState.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/NewPlayers/NewPlayerFunnel']>()

const page = usePage()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const stepLabels: Record<typeof props.steps[number]['step'], { label: string, description: string }> = {
    joined: { label: 'Joined', description: 'Played on the server for the first time' },
    returned: { label: 'Came back', description: 'Played again on a later day' },
    linked_account: { label: 'Linked an account', description: 'Has a website account linked now' },
    set_home: { label: 'Set a home', description: 'Has at least one home now' },
    voted: { label: 'Voted', description: 'Voted for the server at least once' },
    paid: { label: 'Paid', description: 'Donated or bought currency, and was not refunded' },
}

const joined = computed(() => props.steps[0]?.reached ?? 0)
const rows = computed(() => props.steps.map((step, index) => {
    const before = props.steps[index - 1]?.reached ?? null

    return {
        ...step,
        ...stepLabels[step.step],
        share: share(step.reached, joined.value),
        lost: before === null || before === 0 ? null : before - step.reached,
        lostShare: before === null ? 0 : share(before - step.reached, before),
        /** Took this step without one of the steps before it. */
        skippedAhead: step.players - step.reached,
    }
}))

function share(part: number, whole: number): number {
    return whole === 0 ? 0 : Math.round((part / whole) * 100)
}

function applyFilters(): void {
    router.get(Routes.analyze.newPlayers, { ...filters }, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onStart: () => {
            isLoading.value = true
        },
        onFinish: () => {
            isLoading.value = false
        },
    })
}
</script>

<template>
    <div class="space-y-6">
        <Head title="Analyze New Players" />

        <PageHeader
            title="New Players"
            description="How far players get after they first join."
        />

        <ErrorAlert v-if="hasErrors" :errors="errors" />

        <AnalyticsFilterCard
            v-model:from="filters.from"
            v-model:to="filters.to"
            :applied-from="props.filters.from"
            :applied-to="props.filters.to"
            :is-loading="isLoading"
            :has-errors="hasErrors"
            @apply="applyFilters"
        />

        <Card class="space-y-4 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <div>
                <h2 class="text-base font-semibold text-foreground">From first join to first payment</h2>
                <p class="mt-1 text-sm text-muted">
                    Players who first joined in this range, and what they have done since. Each bar counts players who also took every step above it.
                    Recent players have had less time, so compare ranges that ended a while ago.
                </p>
            </div>

            <EmptyState
                v-if="joined === 0"
                title="Nobody joined for the first time in this range"
                description="Players who joined before sessions were recorded are left out. Try a longer date range."
                :icon="Icons.users"
            />
            <ol v-else class="space-y-5" aria-label="Steps of new players">
                <li v-for="row in rows" :key="row.step">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <p class="text-sm">
                            <span class="font-medium text-foreground">{{ row.label }}</span>
                            <span class="ml-2 text-muted">{{ row.description }}</span>
                        </p>
                        <p class="text-sm tabular-nums text-foreground">
                            <span class="font-semibold">{{ row.reached.toLocaleString() }}</span>
                            <span class="ml-2 inline-block w-10 text-right text-muted">{{ row.share }}%</span>
                        </p>
                    </div>
                    <div class="mt-1.5 h-6 rounded-sm bg-surface-muted" aria-hidden="true">
                        <div class="h-full rounded-sm bg-accent" :style="{ width: `${(row.reached / joined) * 100}%` }" />
                    </div>
                    <p v-if="row.lost !== null || row.skippedAhead > 0" class="mt-1 text-xs text-muted">
                        <template v-if="row.lost !== null">
                            {{ row.lost.toLocaleString() }} stopped before this step ({{ row.lostShare }}%).
                        </template>
                        <template v-if="row.skippedAhead > 0">
                            {{ row.skippedAhead.toLocaleString() }} more did this without every step above.
                        </template>
                    </p>
                </li>
            </ol>
        </Card>
    </div>
</template>
