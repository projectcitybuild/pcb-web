<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import DateTimeInput from '../../../../../Components/Forms/DateTimeInput.vue'
import FormActions from '../../../../../Components/Forms/FormActions.vue'
import FormErrorSummary from '../../../../../Components/Forms/FormErrorSummary.vue'
import FormField from '../../../../../Components/Forms/FormField.vue'
import FormNotice from '../../../../../Components/Forms/FormNotice.vue'
import FormSection from '../../../../../Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '../../../../../Components/Forms/useUnsavedChangesWarning'
import Input from '../../../../../Components/Input.vue'
import usePermissions from '../../../../../Composables/usePermissions'

interface Props {
    account?: App.Http.Data.AdminAccountData,
    method: 'post' | 'put',
    url: string,
}

interface AccountFormData {
    username: string,
    email: string,
    password: string | null,
    created_at: Date,
}

const props = defineProps<Props>()
const { can } = usePermissions()

const isEdit = computed(() => props.account != null)
/** The email in the account is redacted, so it must not be submitted. */
const isEmailHidden = computed(() => isEdit.value && !can('web.manage.accounts.view_email'))

const form = useForm<AccountFormData>(() => props.method, () => props.url, {
    username: props.account?.username ?? '',
    email: isEmailHidden.value ? '' : props.account?.email ?? '',
    password: null,
    created_at: props.account?.created_at
        ? new Date(props.account.created_at)
        : new Date(),
})

useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="Account Information"
            description="Set the account's sign-in name and email address."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="username"
                    label="Username"
                    :error="form.errors.username"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.username" @change="form.validate('username')" autocomplete="username" />
                </FormField>
                <FormField
                    id="email"
                    :label="isEmailHidden ? 'New email address' : 'Email address'"
                    :description="isEmailHidden ? `Leave blank to keep ${props.account?.email}.` : undefined"
                    :error="form.errors.email"
                    :required="!isEmailHidden"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.email" @change="form.validate('email')" type="email" autocomplete="email" />
                </FormField>
            </div>
        </FormSection>

        <FormSection
            title="Authentication"
            description="Manage the password used to sign in to the website."
        >
            <FormField
                id="password"
                :label="isEdit ? 'New password' : 'Password'"
                :description="isEdit
                    ? 'Leave blank to keep the current password.'
                    : 'Use a strong password that meets the configured password policy.'"
                :error="form.errors.password"
                :required="!isEdit"
                v-slot="field"
            >
                <Input
                    v-bind="field"
                    v-model="form.password"
                    type="password"
                    autocomplete="new-password"
                />
            </FormField>
        </FormSection>

        <FormSection
            title="Account Metadata"
            description="Review the account creation date."
        >
            <DateTimeInput
                id="created_at"
                label="Created at"
                :error="form.errors.created_at"
                required
                v-model="form.created_at"
            />
        </FormSection>

        <FormNotice v-if="!isEdit" type="warning" title="Account activation">
            This creates an unactivated account. After creation, either force-activate the account or send its activation email.
        </FormNotice>

        <FormActions
            :submit-label="isEdit ? 'Update account' : 'Create account'"
            :cancel-href="Routes.manage.accounts.list"
            :processing="form.processing"
            sticky
        />
    </form>
</template>
