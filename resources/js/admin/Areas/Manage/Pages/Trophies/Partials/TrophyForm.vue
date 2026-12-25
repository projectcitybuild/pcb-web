<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import AccountPicker from '@/admin/Components/Forms/AccountPicker.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import DangerZone from '@/admin/Components/Forms/DangerZone.vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'

interface Props {
    trophy?: App.Http.Data.Admin.Manage.Trophies.AdminTrophyData,
    events: App.Http.Data.Admin.Manage.Events.AdminEventOptionData[],
    initialAccount?: App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null,
    initialEventId?: number | null,
    method: 'post' | 'put',
    url: string,
}

interface TrophyFormData {
    account_id: number | null,
    event_id: number | null,
    event_name: string,
    placement: number | string,
    awarded_on: string,
}

const props = defineProps<Props>()

const form = useForm<TrophyFormData>(() => props.method, () => props.url, {
    account_id: props.trophy?.account.id ?? props.initialAccount?.id ?? null,
    event_id: props.trophy?.event_id ?? props.initialEventId ?? null,
    event_name: props.trophy?.event_name ?? '',
    placement: props.trophy?.placement ?? '',
    awarded_on: props.trophy?.awarded_on ?? '',
})

const isEdit = computed(() => props.trophy != null)
useUnsavedChangesWarning(form)

const account = ref<App.Http.Data.Admin.Manage.Accounts.AdminAccountOptionData | null>(props.trophy?.account ?? props.initialAccount ?? null)

watch(account, (selected) => {
    form.account_id = selected?.id ?? null
    form.clearErrors('account_id')
})

function selectEvent(value: string | number): void {
    form.event_id = value === '' ? null : Number(value)
    form.event_name = ''
    form.clearErrors('event_id', 'event_name')
}

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.trophy && !form.processing) {
        form.delete(Routes.manage.trophies.delete(props.trophy.id))
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="Recipient"
            description="Choose who receives the trophy. For a team, award one to each member."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="account_id"
                    label="Account"
                    :error="form.errors.account_id"
                    required
                    class="sm:col-span-2"
                    v-slot="field"
                >
                    <AccountPicker
                        :id="field.id"
                        v-model="account"
                        :search-url="Routes.manage.trophies.searchAccounts"
                        :invalid="form.errors.account_id !== undefined"
                    />
                </FormField>
            </div>
        </FormSection>

        <FormSection
            title="Result"
            description="Say what the trophy is for."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="event_id"
                    label="Event"
                    :error="form.errors.event_id"
                    v-slot="field"
                >
                    <Select
                        v-bind="field"
                        :model-value="form.event_id"
                        @update:model-value="selectEvent"
                    >
                        <option value="">Not listed</option>
                        <option v-for="event in props.events" :key="event.id" :value="event.id">
                            {{ event.title }}
                        </option>
                    </Select>
                </FormField>
                <FormField
                    v-if="form.event_id === null"
                    id="event_name"
                    label="Event name"
                    description="For an event that is not in the list."
                    :error="form.errors.event_name"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.event_name" placeholder="eg. Build-Off 2015" @change="form.validate('event_name')" />
                </FormField>
                <FormField
                    id="placement"
                    label="Placement"
                    description="1 for first place. Leave blank if there was no ranking."
                    :error="form.errors.placement"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.placement" type="number" min="1" max="1000" @change="form.validate('placement')" />
                </FormField>
                <FormField
                    id="awarded_on"
                    label="Date awarded"
                    description="Leave blank if it is not known."
                    :error="form.errors.awarded_on"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.awarded_on" type="date" @change="form.validate('awarded_on')" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update trophy' : 'Award trophy'"
            :cancel-href="Routes.manage.trophies.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="isEdit"
            title="Delete trophy"
            description="Permanently take this trophy away from the account."
            confirm-message="This cannot be undone."
            confirm-title="Yes, Delete It"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
