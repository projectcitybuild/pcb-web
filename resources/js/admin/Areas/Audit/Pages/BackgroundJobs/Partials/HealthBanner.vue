<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { computed } from 'vue'
import { Routes } from '../../../../../Navigation/Routes'
import SvgIcon, { Icons } from '../../../../../Components/SvgIcon.vue'

type Health = AdminInertiaPageProps['audit/BackgroundJobs/Overview']['dashboard']['health']

const props = defineProps<{
    health: Health
}>()

const appearance = computed(() => ({
    healthy: {
        title: 'All queues healthy',
        icon: Icons.check,
        frame: 'border-success/30 bg-success-soft',
        iconTone: 'text-success',
    },
    warning: {
        title: 'Needs attention',
        icon: Icons.warning,
        frame: 'border-warning/30 bg-warning-soft',
        iconTone: 'text-warning',
    },
    critical: {
        title: 'Action needed',
        icon: Icons.alert,
        frame: 'border-danger/30 bg-danger-soft',
        iconTone: 'text-danger',
    },
})[props.health.status])

const workload = computed(() => {
    if (props.health.waiting === null || props.health.running === null) {
        return null
    }

    return `${props.health.waiting.toLocaleString()} waiting · ${props.health.running.toLocaleString()} running across all queues`
})

function issueUrl(issue: Health['issues'][number]): string | null {
    switch (issue.page) {
        case 'runs':
            return `${Routes.audit.backgroundJobs.runs}?${new URLSearchParams(issue.filters)}`
        case 'scheduled-tasks':
            return Routes.audit.backgroundJobs.scheduledTasks
        default:
            return null
    }
}
</script>

<template>
    <section class="flex gap-3 rounded-lg border px-4 py-3" :class="appearance.frame" aria-labelledby="queue-health-title">
        <SvgIcon :svg="appearance.icon" class="mt-0.5 size-5 shrink-0" :class="appearance.iconTone" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <h2 id="queue-health-title" class="font-semibold text-foreground">{{ appearance.title }}</h2>
            <p v-if="workload" class="mt-0.5 text-sm text-muted">{{ workload }}</p>
            <ul v-if="health.issues.length > 0" class="mt-2 space-y-1 text-sm">
                <li v-for="issue in health.issues" :key="issue.message" class="flex items-start gap-2">
                    <span
                        class="mt-1.5 size-1.5 shrink-0 rounded-full"
                        :class="issue.severity === 'critical' ? 'bg-danger' : 'bg-warning'"
                        aria-hidden="true"
                    />
                    <span class="sr-only">{{ issue.severity === 'critical' ? 'Critical:' : 'Warning:' }}</span>
                    <Link
                        v-if="issueUrl(issue)"
                        prefetch
                        :href="issueUrl(issue)!"
                        class="font-medium text-foreground underline decoration-border-strong underline-offset-2 hover:decoration-foreground focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    >
                        {{ issue.message }}
                    </Link>
                    <span v-else class="font-medium text-foreground">{{ issue.message }}</span>
                </li>
            </ul>
        </div>
    </section>
</template>
