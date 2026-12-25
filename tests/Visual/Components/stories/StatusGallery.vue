<script setup lang="ts">
import { IconTrophy } from '@tabler/icons-vue'
import Button from '../../../../resources/js/admin/Components/Ui/Button.vue'
import EmptyState from '../../../../resources/js/admin/Components/Ui/EmptyState.vue'
import StatusFilterLinks from '../../../../resources/js/admin/Components/Ui/StatusFilterLinks.vue'
import Timeline from '../../../../resources/js/admin/Components/Ui/Timeline.vue'
import TimelineItem from '../../../../resources/js/admin/Components/Ui/TimelineItem.vue'
</script>

<template>
    <div class="grid gap-6">
        <StatusFilterLinks href="/review/ban-appeals" status="open" ariaLabel="Filter by status" />
        <Timeline>
            <TimelineItem>Banned for griefing</TimelineItem>
            <TimelineItem>
                Appeal sent
                <p class="text-sm text-muted">The player asked for a second chance.</p>
            </TimelineItem>
            <TimelineItem>Ban lifted</TimelineItem>
        </Timeline>
        <EmptyState title="No trophies yet" description="Trophies that players win at events show here." :icon="IconTrophy">
            <template #actions>
                <Button>Add a trophy</Button>
            </template>
        </EmptyState>
    </div>
</template>
