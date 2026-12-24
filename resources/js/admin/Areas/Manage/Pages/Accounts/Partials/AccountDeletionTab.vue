<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import Card from '../../../../../Components/ManageCard.vue'
import Pill from '../../../../../Components/Pill.vue'
import DateTime from '../../../../../Components/DateTime.vue'
import LinkButton from '../../../../../Components/LinkButton.vue'
import OutlinedButton from '../../../../../Components/OutlinedButton.vue'
import ConfirmDialog from '../../../../../Components/ConfirmDialog.vue'
import TabPanel from '../../../../../Components/TabPanel.vue'
import usePermissions from '../../../../../Composables/usePermissions'
import useToast from '../../../../../Composables/useToast'

interface Props {
    account: App.Http.Data.AdminAccountData,
    deletion: App.Http.Data.AdminAccountDeletionData,
    activeTab: string,
}
const props = defineProps<Props>()

const { can } = usePermissions()
const toast = useToast()
const deleteModal = ref<InstanceType<typeof ConfirmDialog>>()
const cancelDeletionModal = ref<InstanceType<typeof ConfirmDialog>>()
const scrubImmediately = ref(false)

function deleteAccount(): void {
    deleteModal.value?.close()
    router.delete('/manage/accounts/' + props.account.id, {
        data: { scrub_immediately: scrubImmediately.value },
        onError: (errors) => {
            toast.error(errors.error ?? 'The account could not be deleted.')
        },
        onHttpException: () => {
            toast.error('The account could not be deleted. You may not be allowed to delete it.')
            return false
        },
    })
}

function openDeleteModal(): void {
    scrubImmediately.value = false
    deleteModal.value?.open()
}

function cancelDeletion(): void {
    cancelDeletionModal.value?.close()
    router.delete(`/manage/accounts/${props.account.id}/deletion`, {
        onError: (errors) => {
            toast.error(errors.error ?? 'The deletion could not be cancelled.')
        },
    })
}
</script>

<template>
    <TabPanel tab-id="deletion" id-prefix="account" :active-tab="props.activeTab" class="mt-4">
        <Card>
            <div class="space-y-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-foreground">Account deletion</h2>
                    <Pill v-if="deletion.risk_level" :variant="deletion.risk_level === 'high' ? 'danger' : 'success'" class="font-semibold">
                        {{ deletion.risk_level === 'high' ? 'High' : 'Low' }} risk: score {{ deletion.risk_score }}
                    </Pill>
                </div>

                <p v-if="deletion.email_match" class="font-medium text-danger">{{ deletion.email_match }}</p>

                <ul v-if="deletion.reasons.length" class="list-disc pl-5 text-foreground">
                    <li v-for="reason in deletion.reasons" :key="reason">{{ reason }}</li>
                </ul>
                <p v-else-if="deletion.risk_level" class="text-muted">Low risk account.</p>

                <p v-if="deletion.status === 'none'" class="font-medium text-foreground">If you delete this account:</p>
                <ul class="list-disc pl-5 text-muted">
                    <li v-for="outcome in deletion.outcomes" :key="outcome">{{ outcome }}</li>
                </ul>

                <p v-if="deletion.subscription_warning" class="font-medium text-danger">{{ deletion.subscription_warning }}</p>

                <p v-if="deletion.status === 'pending'" class="text-foreground">
                    Scrub due <DateTime :value="deletion.scrub_due_at" />
                </p>
                <p v-if="deletion.status === 'scrubbed' && deletion.archive_expires_at" class="text-foreground">
                    Archive erased <DateTime :value="deletion.archive_expires_at" />
                </p>

                <div class="flex flex-wrap gap-2">
                    <OutlinedButton v-if="!account.is_deleted" variant="danger" @click="openDeleteModal">
                        Delete Account
                    </OutlinedButton>
                    <OutlinedButton v-if="deletion.can_cancel" variant="secondary" @click="cancelDeletionModal?.open()">
                        Cancel deletion
                    </OutlinedButton>
                    <LinkButton
                        v-if="deletion.has_archive && can('web.manage.accounts.view_deletion_archive')"
                        :href="`/manage/accounts/${account.id}/deletion-archive`"
                        variant="outline"
                    >
                        View archive
                    </LinkButton>
                </div>
            </div>
        </Card>

        <ConfirmDialog
            ref="deleteModal"
            title="Delete this account?"
            message="The account will be locked and players unlinked."
            confirm-title="Yes, Delete It"
            :on-confirm="deleteAccount"
        >
            <p v-if="deletion.subscription_warning" class="mt-4 text-sm font-medium text-danger">{{ deletion.subscription_warning }}</p>
            <label class="mt-4 flex items-start gap-2 text-sm text-foreground">
                <input v-model="scrubImmediately" type="checkbox" class="mt-1">
                <span>Scrub immediately, without the 14 day grace period. This cannot be undone.</span>
            </label>
        </ConfirmDialog>

        <ConfirmDialog
            ref="cancelDeletionModal"
            title="Cancel this deletion?"
            message="The account is unlocked and its players are linked again. Cancelled subscriptions are not restored."
            confirm-title="Restore Account"
            confirm-variant="primary"
            :on-confirm="cancelDeletion"
        />
    </TabPanel>
</template>
