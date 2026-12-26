<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref, watch } from 'vue'
import { Routes } from '@/admin/Navigation/Routes'
import BarList from '@/admin/Components/Charts/BarList.vue'
import Card from '@/admin/Components/Ui/Card.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import Table from '@/admin/Components/Table/Table.vue'
import TableCell from '@/admin/Components/Table/TableCell.vue'
import TableHead from '@/admin/Components/Table/TableHead.vue'
import TableRow from '@/admin/Components/Table/TableRow.vue'
import AnalyticsFilterCard from '@/admin/Areas/Analyze/AnalyticsFilterCard.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['analyze/WorldsAndWarps/WorldsAndWarpsDashboard']>()

const page = usePage()
const filters = reactive({ ...props.filters })
const isLoading = ref(false)

const errors = computed(() => page.props.errors ?? {})
const hasErrors = computed(() => Object.keys(errors.value).length > 0)

watch(() => props.filters, (currentFilters) => {
    Object.assign(filters, currentFilters)
}, { deep: true })

const worldBars = computed(() => props.worlds.worlds.map(world => ({
    key: world.uuid,
    label: worldLabel(world),
    value: world.players,
})))

function worldLabel(world: { uuid: string, name: string | null }): string {
    return world.name ?? `Unnamed world (${world.uuid.slice(0, 8)})`
}

function applyFilters(): void {
    router.get(Routes.analyze.worldsAndWarps, { ...filters }, {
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
        <Head title="Analyze Worlds and Warps" />

        <PageHeader
            title="Worlds & Warps"
            description="Where players go, and which warps they use."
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

        <div class="space-y-6 transition-opacity" :class="isLoading ? 'opacity-60' : ''" :aria-busy="isLoading">
            <section class="space-y-4" aria-labelledby="worlds-heading">
                <div>
                    <h2 id="worlds-heading" class="text-lg font-semibold text-foreground">Worlds</h2>
                    <p class="mt-1 text-sm text-muted">
                        Teleports from one world to another. Only the last 6 months and each player's last 100 teleports are kept,
                        so players who teleport a lot are counted less in long ranges.
                    </p>
                </div>

                <div class="grid items-start gap-4 xl:grid-cols-2">
                    <Card class="min-w-0 space-y-4">
                        <div>
                            <h3 class="text-base font-semibold text-foreground">Most visited</h3>
                            <p class="mt-1 text-sm text-muted">
                                Different players who teleported into each world, as a share of the
                                {{ worlds.totalPlayers.toLocaleString() }} who changed worlds.
                            </p>
                        </div>
                        <BarList
                            :items="worldBars"
                            :total="worlds.totalPlayers"
                            label="Players per world"
                            empty-message="Nobody teleported to another world in this range."
                        />
                    </Card>

                    <Card padding="none" class="min-w-0">
                        <div class="p-4">
                            <h3 class="text-base font-semibold text-foreground">Common routes</h3>
                            <p class="mt-1 text-sm text-muted">Where players go from each world.</p>
                        </div>
                        <Table
                            density="compact"
                            :empty="routes.length === 0"
                            empty-message="Nobody teleported to another world in this range"
                            :columns="4"
                            :empty-icon="Icons.world"
                        >
                            <template #header>
                                <tr>
                                    <TableHead>From</TableHead>
                                    <TableHead>To</TableHead>
                                    <TableHead align="end">Teleports</TableHead>
                                    <TableHead align="end">Players</TableHead>
                                </tr>
                            </template>
                            <TableRow v-for="route in routes" :key="`${route.from.uuid}-${route.to.uuid}`">
                                <TableCell>{{ worldLabel(route.from) }}</TableCell>
                                <TableCell>{{ worldLabel(route.to) }}</TableCell>
                                <TableCell align="end">{{ route.teleports.toLocaleString() }}</TableCell>
                                <TableCell align="end">{{ route.players.toLocaleString() }}</TableCell>
                            </TableRow>
                        </Table>
                    </Card>
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="warps-heading">
                <div>
                    <h2 id="warps-heading" class="text-lg font-semibold text-foreground">Warps</h2>
                    <p class="mt-1 text-sm text-muted">
                        How often players ran /warp for the warps that exist now.
                        <template v-if="warps.unknownUses > 0">
                            Another {{ warps.unknownUses.toLocaleString() }} used a name without a warp: mistyped, renamed or deleted.
                        </template>
                        Commands are kept for one year.
                    </p>
                </div>

                <div class="grid items-start gap-4 xl:grid-cols-2">
                    <Card padding="none" class="min-w-0">
                        <h3 class="p-4 text-base font-semibold text-foreground">Most used</h3>
                        <Table
                            density="compact"
                            :empty="warps.popular.length === 0"
                            empty-message="No warps were used in this range"
                            :columns="3"
                            :empty-icon="Icons.warp"
                        >
                            <template #header>
                                <tr>
                                    <TableHead>Warp</TableHead>
                                    <TableHead align="end">Uses</TableHead>
                                    <TableHead align="end">Players</TableHead>
                                </tr>
                            </template>
                            <TableRow v-for="warp in warps.popular" :key="warp.name">
                                <TableCell><span class="font-medium">{{ warp.name }}</span></TableCell>
                                <TableCell align="end">{{ warp.uses.toLocaleString() }}</TableCell>
                                <TableCell align="end">{{ warp.players.toLocaleString() }}</TableCell>
                            </TableRow>
                        </Table>
                    </Card>

                    <Card class="min-w-0 space-y-4">
                        <div>
                            <h3 class="text-base font-semibold text-foreground">Not used</h3>
                            <p class="mt-1 text-sm text-muted">{{ warps.unused.length.toLocaleString() }} warps that nobody used in this range.</p>
                        </div>
                        <ul v-if="warps.unused.length > 0" class="flex max-h-96 flex-wrap gap-2 overflow-y-auto" aria-label="Warps that nobody used">
                            <li
                                v-for="name in warps.unused"
                                :key="name"
                                class="max-w-full truncate rounded-full border border-border bg-surface-muted px-3 py-1 text-xs text-foreground"
                            >
                                {{ name }}
                            </li>
                        </ul>
                    </Card>
                </div>
            </section>
        </div>
    </div>
</template>
