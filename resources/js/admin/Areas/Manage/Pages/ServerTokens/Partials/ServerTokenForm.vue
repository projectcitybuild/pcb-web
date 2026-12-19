<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import DangerZone from '../../../../../Components/Forms/DangerZone.vue'
import FormActions from '../../../../../Components/Forms/FormActions.vue'
import FormErrorSummary from '../../../../../Components/Forms/FormErrorSummary.vue'
import FormField from '../../../../../Components/Forms/FormField.vue'
import FormSection from '../../../../../Components/Forms/FormSection.vue'
import Input from '../../../../../Components/Input.vue'
import Select from '../../../../../Components/Select.vue'
import Textarea from '../../../../../Components/Textarea.vue'
import { useUnsavedChangesWarning } from '../../../../../Components/Forms/useUnsavedChangesWarning'

interface Props {
    token?: App.Http.Data.AdminServerTokenData,
    servers: { id: number, name: string }[],
    method: 'post' | 'put',
    url: string,
}

interface ServerTokenFormData {
    description: string,
    token: string,
    allowed_ips: string,
    server_id: number | null,
}

const props = defineProps<Props>()

const form = useForm<ServerTokenFormData>(() => props.method, () => props.url, {
    description: props.token?.description ?? '',
    token: props.token ? '' : generate(),
    allowed_ips: props.token?.allowed_ips?.split(',').join('\n') ?? '',
    server_id: props.token?.server_id ?? null,
})

const isEdit = computed(() => props.token != null)
useUnsavedChangesWarning(form)

function generate(): string {
    const length = 32
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'
    let result = ''
    const randomArray = new Uint8Array(length)
    crypto.getRandomValues(randomArray)
    randomArray.forEach((number) => {
        result += chars[number % chars.length]
    })
    return result
}

function submit(): void {
    form.submit()
}

function destroy(): void {
    if (props.token) {
        form.delete(`/manage/server-tokens/${props.token.id}`)
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="Token Details"
            description="Configure the server, token description, and allowed IP addresses."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="server_id"
                    label="Server"
                    description="The server this token is used to send events to and authenticate with."
                    :error="form.errors.server_id"
                    required
                    v-slot="field"
                >
                    <Select v-bind="field" v-model.number="form.server_id" @change="form.validate('server_id')">
                        <option :value="null" disabled>Select a server</option>
                        <option v-for="server in props.servers" :key="server.id" :value="server.id">
                            {{ server.name }}
                        </option>
                    </Select>
                </FormField>
                <FormField
                    id="description"
                    label="Description"
                    description="Write a description that notes what is consuming the token (eg. PCBridge)."
                    :error="form.errors.description"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.description" @change="form.validate('description')" placeholder="For PCBridge" />
                </FormField>
                <p v-if="isEdit" class="text-sm text-gray-600 dark:text-gray-400">
                    The access token is hidden after creation. To use a new token, delete this one and create a new token.
                </p>
                <FormField
                    id="allowed_ips"
                    label="Allowed IPs"
                    description="IP addresses permitted to use this token to hit the API, one per line. Leave blank if any IP address is allowed."
                    :error="form.errors.allowed_ips"
                    class="sm:col-span-2"
                    v-slot="field"
                >
                    <Textarea v-bind="field" v-model="form.allowed_ips" @change="form.validate('allowed_ips')" rows="4" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update token' : 'Create token'"
            :cancel-href="Routes.manage.serverTokens.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="isEdit"
            title="Delete server token"
            description="Permanently revoke and remove this server token."
            confirm-message="This cannot be undone."
            confirm-title="Yes, Delete It"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
