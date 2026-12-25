<script setup lang="ts">
import Card from '@/admin/Components/Ui/Card.vue'
import DateTime from '@/admin/Components/Ui/DateTime.vue'

interface Props {
    application: App.Http.Data.Admin.Review.StaffApplications.AdminStaffApplicationData,
}
defineProps<Props>()
</script>

<template>
    <Card
        :variant="application.status === 'approved' ? 'success' : 'danger'"
        padding="none"
    >
        <div :class="application.status === 'approved' ? 'bg-success' : 'bg-danger'" class="p-4">
            <h2
                class="text-base font-semibold"
                :class="application.status === 'approved' ? 'text-success-foreground' : 'text-danger-foreground'"
            >
                Decision: {{ application.status === 'approved' ? 'Approved' : 'Denied' }}
            </h2>
        </div>

        <div v-if="application.status === 'denied'" class="whitespace-pre-wrap p-4 italic">
            {{ application.denied_reason }}
        </div>

        <div class="border-t border-border p-4">
            <dl class="flex items-center justify-between gap-2">
                <dt class="text-sm text-muted">Decided At</dt>
                <dd class="text-sm text-foreground">
                    <DateTime :value="application.closed_at" />
                </dd>
            </dl>
        </div>
    </Card>
</template>
