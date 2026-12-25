<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { differenceInCalendarDays } from 'date-fns'
import { IconChevronRight } from '@tabler/icons-vue'
import Card from '@/admin/Components/Ui/Card.vue'
import EmptyState from '@/admin/Components/Ui/EmptyState.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import type { SidebarChild } from '@/admin/Navigation/types'
import { sidebarMenu } from '../Sidebar'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/Home']>()

const page = usePage()
const { can } = usePermissions()

type QueueKey = keyof App.Http.Data.Admin.Review.ReviewHomeOldestPendingData
type ReviewQueue = SidebarChild & { countKey: QueueKey }

/** An item waiting longer than this is flagged so stalled queues stand out. */
const STALE_AFTER_DAYS = 7

const queues = computed(() => sidebarMenu
    .flatMap(section => section.children)
    .filter((item): item is ReviewQueue => item.countKey !== undefined && (!item.permission || can(item.permission)))
    .map(item => {
        const oldest = props.oldestPending[item.countKey]

        return {
            ...item,
            count: Number(page.props[item.countKey] ?? 0),
            oldest,
            isStale: oldest !== null && differenceInCalendarDays(new Date(), new Date(oldest)) > STALE_AFTER_DAYS,
        }
    }))

const totalWaiting = computed(() => queues.value.reduce((total, queue) => total + queue.count, 0))

const description = computed(() => {
    if (queues.value.length === 0) {
        return undefined
    }

    return totalWaiting.value === 0
        ? 'Every queue is clear.'
        : `${totalWaiting.value} ${totalWaiting.value === 1 ? 'item is' : 'items are'} waiting for a decision.`
})
</script>

<template>
    <Head title="Overview" />

    <div class="space-y-6">
        <PageHeader title="Overview" :description="description" />

        <Card v-if="queues.length > 0" padding="none">
            <ul aria-label="Review queues" class="divide-y divide-border">
                <li v-for="queue in queues" :key="queue.route">
                    <Link
                        prefetch
                        :href="queue.route"
                        class="group flex items-center gap-4 px-5 py-4 transition-colors hover:bg-surface-muted/60 focus-visible:bg-surface-muted focus-visible:outline-hidden"
                    >
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-muted" aria-hidden="true">
                            <SvgIcon :svg="Icons[queue.icon]" class="size-[18px]" />
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-foreground">{{ queue.title }}</span>
                            <span v-if="queue.oldest" class="mt-0.5 block text-xs" :class="queue.isStale ? 'font-medium text-warning' : 'text-muted'">
                                Oldest arrived <RelativeTime :value="queue.oldest" />
                            </span>
                            <span v-else class="mt-0.5 block text-xs text-subtle">Nothing waiting</span>
                        </span>

                        <span
                            class="min-w-8 text-right text-lg font-semibold tabular-nums"
                            :class="queue.count > 0 ? 'text-foreground' : 'text-subtle'"
                        >
                            {{ queue.count }}
                            <span class="sr-only">waiting</span>
                        </span>

                        <IconChevronRight
                            :size="16"
                            class="shrink-0 text-subtle transition-transform group-hover:translate-x-0.5 group-hover:text-muted"
                            aria-hidden="true"
                        />
                    </Link>
                </li>
            </ul>
        </Card>

        <Card v-else>
            <EmptyState
                title="No review queues"
                description="Your account can't review any queues yet. Ask an administrator for access."
                :icon="Icons.gavel"
            />
        </Card>
    </div>
</template>
