<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import Card from '@/admin/Components/Ui/Card.vue'
import EmptyState from '@/admin/Components/Ui/EmptyState.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import FunnelChart from '@/admin/Components/Charts/FunnelChart.vue'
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
const funnelSteps = computed(() => props.steps.map(({ step, reached, players }) => ({
    key: step,
    ...stepLabels[step],
    value: reached,
    note: players > reached ? `${(players - reached).toLocaleString()} more did this without every step above.` : undefined,
})))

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
                    Players who first joined in this range, and what they have done since. Each step counts players who also took every step above it.
                    Recent players have had less time, so compare ranges that ended a while ago.
                </p>
            </div>

            <EmptyState
                v-if="joined === 0"
                title="Nobody joined for the first time in this range"
                description="Players who joined before sessions were recorded are left out. Try a longer date range."
                :icon="Icons.users"
            />
            <FunnelChart v-else label="Steps of new players" :steps="funnelSteps" />
        </Card>
    </div>
</template>
