<script setup lang="ts">
import Card from '@/admin/Components/Ui/Card.vue'
import { useForm } from '@inertiajs/vue3'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import ConfirmDialog from '@/admin/Components/Ui/ConfirmDialog.vue'
import { computed, ref } from 'vue'
import Button from '@/admin/Components/Ui/Button.vue'
import Textarea from '@/admin/Components/Ui/Textarea.vue'
import { Routes } from '@/admin/Navigation/Routes'

interface Props {
    application: App.Http.Data.Admin.Review.StaffApplications.AdminStaffApplicationData,
}
const props = defineProps<Props>()

const form = useForm({
    deny_reason: null as string | null,
})

type Decision = 'approve' | 'deny'
const decision = ref<Decision | null>(null)
const confirmationDialog = ref<InstanceType<typeof ConfirmDialog> | null>(null)
const confirmationMessage = computed(() =>
    `You are about to ${decision.value} Staff Application #${props.application.id}. The applicant will be emailed and this decision cannot be reversed.`)

function requestConfirmation() {
    if (!form.processing) {
        confirmationDialog.value?.open()
    }
}

function confirmDecision() {
    if (form.processing || decision.value === null) {
        return
    }

    confirmationDialog.value?.close()

    if (decision.value === 'approve') {
        form.post(Routes.review.staffApplications.approve(props.application.id))
        return
    }

    form.post(Routes.review.staffApplications.deny(props.application.id))
}
</script>

<template>
    <div>
        <Card padding="none">
            <div class="p-4">
                <h2 class="text-base font-semibold">Review panel</h2>
                <p class="mt-1 text-sm text-muted">Choose an outcome for this application.</p>
            </div>

            <fieldset class="flex flex-col gap-2 border-t border-border p-4">
                <legend class="sr-only">Staff decision</legend>
                <label for="approve" class="flex items-center gap-2 text-sm font-medium text-foreground">
                    <input
                        id="approve"
                        v-model="decision"
                        type="radio"
                        name="decision"
                        value="approve"
                        class="size-4 accent-primary focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    />
                    Approve
                </label>
                <label for="deny" class="flex items-center gap-2 text-sm font-medium text-foreground">
                    <input
                        id="deny"
                        v-model="decision"
                        type="radio"
                        name="decision"
                        value="deny"
                        class="size-4 accent-primary focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                    />
                    Deny
                </label>

                <div class="mt-2 text-sm text-muted">
                    <strong>Applications cannot be re-opened after submitting this form.</strong><br />
                    Please finalize the decision with the staff team before proceeding.
                </div>
            </fieldset>

            <form v-if="decision !== null" class="border-t border-border p-4" @submit.prevent>
                <ErrorAlert v-if="form.hasErrors" :errors="form.errors" class="mb-4"/>

                <template v-if="decision === 'approve'">
                    <p class="text-sm text-muted">
                        The applicant is emailed that a staff member will contact them on Discord about next steps.
                        Staff roles are not assigned automatically.
                    </p>

                    <Button
                        variant="primary"
                        :loading="form.processing"
                        class="mt-8"
                        @click="requestConfirmation"
                    >
                        Approve and Close
                    </Button>
                </template>

                <template v-if="decision === 'deny'">
                    <Textarea
                        id="deny_reason"
                        v-model="form.deny_reason"
                        rows="10"
                        label="Denial Reason & Feedback"
                        description="This message is emailed to the applicant and shown on their application status page."
                        :error="form.errors.deny_reason"
                    />

                    <Button
                        variant="danger"
                        :loading="form.processing"
                        class="mt-8"
                        @click="requestConfirmation"
                    >
                        Deny and Close
                    </Button>
                </template>
            </form>
        </Card>

        <ConfirmDialog
            ref="confirmationDialog"
            :title="decision === 'approve' ? 'Approve Application?' : 'Deny Application?'"
            :message="confirmationMessage"
            :confirm-title="decision === 'approve' ? 'Approve and Close' : 'Deny and Close'"
            :confirm-variant="decision === 'approve' ? 'primary' : 'danger'"
            :on-confirm="confirmDecision"
        />
    </div>
</template>
