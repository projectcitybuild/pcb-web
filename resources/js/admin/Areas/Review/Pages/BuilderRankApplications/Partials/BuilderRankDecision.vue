<script setup lang="ts">
import { ApplicationStatus } from '@/generated/openapi-enums'
import Card from '@/admin/Components/Ui/Card.vue'
import DateTime from '@/admin/Components/Ui/DateTime.vue'

interface Props {
    application: App.Http.Data.Admin.Review.BuilderRanks.AdminBuilderRankApplicationData,
}
defineProps<Props>()
</script>

<template>
    <div>
        <Card
            v-if="application.status === ApplicationStatus.denied"
            variant="danger"
            padding="none"
        >
            <div class="bg-danger p-4">
                <h2 class="text-base font-semibold text-danger-foreground">Decision: Denied</h2>
            </div>

            <div class="p-4 italic">
                {{ application.denied_reason }}
            </div>

            <div class="p-4 border-t border-border">
                <dl class="flex items-center justify-between gap-2">
                    <dt class="text-sm text-muted">Decided At</dt>
                    <dd class="text-sm text-foreground">
                        <DateTime :value="application.closed_at" />
                    </dd>
                </dl>
            </div>
        </Card>

        <Card
            v-if="application.status === ApplicationStatus.approved"
            variant="success"
            padding="none"
        >
            <div class="bg-success p-4">
                <h2 class="text-base font-semibold text-success-foreground">Decision: Approved</h2>
            </div>

            <div class="p-4 border-t border-border">
                <dl class="flex items-center justify-between gap-2">
                    <dt class="text-sm text-muted">Decided At</dt>
                    <dd class="text-sm text-foreground">
                        <DateTime :value="application.closed_at" />
                    </dd>
                </dl>
            </div>
        </Card>
    </div>
</template>
