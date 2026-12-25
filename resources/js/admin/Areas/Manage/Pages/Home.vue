<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import Card from '@/admin/Components/Ui/Card.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import EmptyState from '@/admin/Components/Ui/EmptyState.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import MinecraftAvatar from '@/admin/Components/Minecraft/MinecraftAvatar.vue'
import RelativeTime from '@/admin/Components/Ui/RelativeTime.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Home']>()

/** Deletions are the change most worth noticing when scanning the feed. */
function eventClass(event: string): string {
    return event === 'deleted' ? 'text-danger' : 'text-muted'
}
</script>

<template>
    <Head title="Management" />

    <div class="space-y-6">
        <PageHeader title="Management" description="Manage the Project City Build platform." />

        <section v-if="props.recentActivities" aria-label="Recent activity" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-foreground">Recent activity</h2>
                <Link
                    prefetch
                    v-if="props.activityUrl"
                    :href="props.activityUrl"
                    class="text-sm font-medium text-foreground underline decoration-border underline-offset-4 hover:text-muted focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    View audit log
                </Link>
            </div>

            <Card padding="none">
                <ol v-if="props.recentActivities.length > 0" class="divide-y divide-border">
                    <li
                        v-for="activity in props.recentActivities"
                        :key="activity.id"
                        class="flex items-start gap-3 px-5 py-3.5"
                    >
                        <MinecraftAvatar
                            v-if="activity.avatarUuid"
                            :uuid="activity.avatarUuid"
                            :size="32"
                            class="mt-0.5 size-8 shrink-0 overflow-hidden rounded-full"
                        />
                        <span
                            v-else
                            aria-hidden="true"
                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-surface-muted text-xs font-semibold text-muted"
                        >
                            {{ activity.actor.charAt(0).toUpperCase() }}
                        </span>
                        <p class="min-w-0 flex-1 break-words pt-1.5 text-sm text-foreground">
                            <span class="font-semibold">{{ activity.actor }}</span>
                            {{ ' ' }}<span :class="eventClass(activity.event)">{{ activity.event }}</span>
                            {{ ' ' }}<span class="font-medium">{{ activity.subject }}</span>
                        </p>
                        <RelativeTime :value="activity.createdAt" class="shrink-0 pt-2 text-xs text-muted" />
                    </li>
                </ol>
                <EmptyState
                    v-else
                    title="No changes yet"
                    description="Changes made in the admin panel will be listed here as they happen."
                    :icon="Icons.auditLogs"
                />
            </Card>
        </section>
    </div>
</template>
