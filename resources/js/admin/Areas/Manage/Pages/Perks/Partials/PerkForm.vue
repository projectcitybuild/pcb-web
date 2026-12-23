<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import DangerZone from '../../../../../Components/Forms/DangerZone.vue'
import FormActions from '../../../../../Components/Forms/FormActions.vue'
import FormErrorSummary from '../../../../../Components/Forms/FormErrorSummary.vue'
import FormField from '../../../../../Components/Forms/FormField.vue'
import FormSection from '../../../../../Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '../../../../../Components/Forms/useUnsavedChangesWarning'
import Input from '../../../../../Components/Input.vue'
import Select from '../../../../../Components/Select.vue'
import Textarea from '../../../../../Components/Textarea.vue'
import { Routes } from '../../../../../Navigation/Routes'

interface Props {
    perk?: App.Http.Data.AdminPerkData,
    allowedPermissionNodes: string[],
    method: 'post' | 'put',
    url: string,
}

interface PerkFormData {
    name: string,
    description: string,
    additional_homes: number | string,
    stacking: string,
    max_quantity: number | string | null,
    permission_nodes: string[],
}

const props = defineProps<Props>()

const form = useForm<PerkFormData>(() => props.method, () => props.url, {
    name: props.perk?.name ?? '',
    description: props.perk?.description ?? '',
    additional_homes: props.perk?.additional_homes ?? 0,
    stacking: props.perk?.stacking ?? 'extend',
    max_quantity: props.perk?.max_quantity ?? null,
    permission_nodes: props.perk?.permission_nodes ?? [],
})
form.transform(data => ({
    ...data,
    max_quantity: data.stacking === 'stack' && data.max_quantity !== '' ? data.max_quantity : null,
}))

const isEdit = computed(() => props.perk != null)
useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.perk) {
        form.delete(Routes.manage.perks.delete(props.perk.id))
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection title="Perk Details" description="Buyers see the name and description in the shop.">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField id="name" label="Name" :error="form.errors.name" required v-slot="field">
                    <Input v-bind="field" v-model="form.name" placeholder="eg. Night Vision" @change="form.validate('name')" />
                </FormField>
                <FormField id="description" label="Description" :error="form.errors.description" v-slot="field">
                    <Textarea v-bind="field" v-model="form.description" @change="form.validate('description')" />
                </FormField>
            </div>
        </FormSection>

        <FormSection title="What It Grants">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField
                    id="additional_homes"
                    label="Extra homes"
                    :error="form.errors.additional_homes"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model.number="form.additional_homes" type="number" min="0" @change="form.validate('additional_homes')" />
                </FormField>
                <fieldset class="grid content-start gap-2">
                    <legend class="mb-1.5 text-sm font-medium text-foreground">Minecraft permission nodes</legend>
                    <label v-for="node in props.allowedPermissionNodes" :key="node" class="flex items-center gap-2 text-sm text-foreground">
                        <input v-model="form.permission_nodes" :value="node" type="checkbox">
                        <span class="break-all font-mono">{{ node }}</span>
                    </label>
                </fieldset>
            </div>
        </FormSection>

        <FormSection title="Buying Again" description="What happens when an account that has this perk buys it again.">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField
                    id="stacking"
                    label="Buying again"
                    :description="props.perk?.has_grants ? 'This cannot be changed, because an account has been given the perk.' : undefined"
                    :error="form.errors.stacking"
                    required
                    v-slot="field"
                >
                    <Select v-bind="field" v-model="form.stacking" :disabled="props.perk?.has_grants" @change="form.validate('stacking')">
                        <option value="extend">Adds time to the current perk</option>
                        <option value="stack">Adds to the amount, such as more homes</option>
                    </Select>
                </FormField>
                <FormField
                    v-if="form.stacking === 'stack'"
                    id="max_quantity"
                    label="Most an account can have"
                    description="Leave empty for no limit."
                    :error="form.errors.max_quantity"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model.number="form.max_quantity" type="number" min="1" @change="form.validate('max_quantity')" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update perk' : 'Create perk'"
            :cancel-href="Routes.manage.perks.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="props.perk?.is_deletable"
            title="Delete perk"
            description="Permanently remove this perk."
            confirm-message="This cannot be undone."
            confirm-title="Yes, Delete It"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
