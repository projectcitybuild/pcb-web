<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'
import Card from '@/admin/Components/Ui/Card.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import { Routes } from '@/admin/Navigation/Routes'
import type { Cosmetic } from '@/lib/cosmetics/cosmetic'
import CosmeticPreview from './CosmeticPreview.vue'
import CosmeticSettingFields from './CosmeticSettingFields.vue'
import { canPreview, editableSettings, submittedSettings } from './cosmeticSettings'
import type { Settings } from './cosmeticSettings'

interface Props {
    cosmetic?: App.Http.Data.Admin.Manage.Shop.AdminCosmeticData,
    slots: App.Http.Data.Admin.Manage.Shop.AdminCosmeticSlotData[],
    method: 'post' | 'put',
    url: string,
}

interface CosmeticFormData {
    slot: App.Domains.Cosmetics.Data.CosmeticSlot,
    key: string,
    name: string,
    is_published: boolean,
    settings: Settings,
}

const props = defineProps<Props>()

const fieldsOf = (slot: CosmeticFormData['slot']) => props.slots.find(({ value }) => value === slot)!.fields

const initialSlot = props.cosmetic?.slot
    ?? props.slots.find(({ value }) => value === 'trail')?.value
    ?? props.slots[0].value

const form = useForm<CosmeticFormData>(() => props.method, () => props.url, {
    slot: initialSlot,
    key: props.cosmetic?.key.split('.')[1] ?? '',
    name: props.cosmetic?.name ?? '',
    is_published: false,
    settings: editableSettings(fieldsOf(initialSlot), props.cosmetic?.settings),
})
form.transform(data => ({ ...data, settings: submittedSettings(fieldsOf(data.slot), data.settings) }))

const isEdit = computed(() => props.cosmetic != null)
const errors = computed(() => form.errors as Record<string, string | undefined>)
const fields = computed(() => fieldsOf(form.slot))
const preview = computed<Cosmetic | null>(() => {
    const settings = submittedSettings(fields.value, form.settings)

    return canPreview(fields.value, settings) ? { slot: form.slot, name: form.name, settings } : null
})
useUnsavedChangesWarning(form)

/** The ID follows the name until the user writes their own. */
const hasOwnKey = ref(isEdit.value)
watch(() => form.name, name => {
    if (!hasOwnKey.value) {
        form.key = name.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 60)
    }
})

function changeSlot(slot: string | number): void {
    const next = slot as CosmeticFormData['slot']
    // Both at once, because the settings of one slot make no sense in another
    form.settings = editableSettings(fieldsOf(next))
    form.slot = next
    form.clearErrors()
}

function validate(path: string): void {
    form.validate(path as Parameters<typeof form.validate>[0])
}

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}
</script>

<template>
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.3fr)_minmax(22rem,1fr)]">
        <aside class="min-w-0 xl:sticky xl:top-20 xl:order-last">
            <CosmeticPreview :cosmetic="preview" />
        </aside>

        <Card padding="none" :clip="false" class="min-w-0">
            <form class="grid gap-6 p-5 sm:p-8" @submit.prevent="submit">
                <FormErrorSummary :errors="form.errors" />

                <FormSection title="Cosmetic Details">
                    <div class="grid items-start gap-4 sm:grid-cols-2">
                        <FormField
                            id="slot"
                            label="Type"
                            description="Players can wear one of each type."
                            :error="form.errors.slot"
                            required
                            v-slot="field"
                        >
                            <Select v-bind="field" :model-value="form.slot" :disabled="isEdit" @update:model-value="changeSlot">
                                <option v-for="slot in props.slots" :key="slot.value" :value="slot.value">{{ slot.label }}</option>
                            </Select>
                        </FormField>
                        <FormField id="name" label="Name" description="Players see this in the loadout menu." :error="form.errors.name" required v-slot="field">
                            <Input v-bind="field" v-model="form.name" maxlength="50" @change="form.validate('name')" />
                        </FormField>
                        <FormField
                            id="key"
                            label="ID"
                            :description="isEdit ? 'This cannot be changed.' : 'This cannot be changed later.'"
                            :error="form.errors.key"
                            required
                            v-slot="field"
                        >
                            <Input
                                v-bind="field"
                                v-model="form.key"
                                class="font-mono"
                                :disabled="isEdit"
                                @input="hasOwnKey = true"
                                @change="form.validate('key')"
                            />
                        </FormField>
                    </div>
                </FormSection>

                <FormSection title="Appearance">
                    <CosmeticSettingFields
                        :key="form.slot"
                        v-model="form.settings"
                        :fields="fields"
                        path="settings"
                        :errors="errors"
                        @change="validate"
                    />
                </FormSection>

                <FormSection title="Publishing">
                    <FormField
                        id="is_published"
                        label="Publish now"
                        description="Shows it in-game to everyone who owns it. Otherwise it is saved as a draft. To sell it, add it to a perk after you publish it."
                        :error="form.errors.is_published"
                        v-slot="field"
                    >
                        <input
                            :id="field.id"
                            v-model="form.is_published"
                            :aria-invalid="field.ariaInvalid"
                            :aria-describedby="`${field.id}-description`"
                            type="checkbox"
                        >
                    </FormField>
                </FormSection>

                <FormActions
                    :submit-label="form.is_published ? 'Save and publish' : 'Save draft'"
                    :cancel-href="Routes.manage.cosmetics.list"
                    :processing="form.processing"
                    sticky
                />
            </form>
        </Card>
    </div>
</template>
