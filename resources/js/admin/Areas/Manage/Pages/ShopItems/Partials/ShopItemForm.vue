<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'
import Input from '@/admin/Components/Ui/Input.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import Textarea from '@/admin/Components/Ui/Textarea.vue'
import { Routes } from '@/admin/Navigation/Routes'

interface Props {
    item?: App.Http.Data.Admin.Manage.Shop.AdminShopItemData,
    perks: { id: number, name: string }[],
    method: 'post' | 'put',
    url: string,
}

interface ShopItemFormData {
    name: string,
    description: string,
    price: number | string,
    is_listed: boolean,
    perks: { perk_id: number | string, duration_months: number | string | null }[],
}

const props = defineProps<Props>()

const form = useForm<ShopItemFormData>(() => props.method, () => props.url, {
    name: props.item?.name ?? '',
    description: props.item?.description ?? '',
    price: props.item?.price ?? '',
    is_listed: props.item?.is_listed ?? false,
    perks: props.item?.perks.map(({ perk_id, duration_months }) => ({ perk_id, duration_months }))
        ?? [{ perk_id: '', duration_months: null }],
})
form.transform(data => ({
    ...data,
    perks: data.perks.map(perk => ({ ...perk, duration_months: perk.duration_months || null })),
}))

const isEdit = computed(() => props.item != null)
const errors = computed(() => form.errors as Record<string, string | undefined>)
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

        <FormSection title="Item Details" description="Shown to buyers in the shop.">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField id="name" label="Name" :error="form.errors.name" required v-slot="field">
                    <Input v-bind="field" v-model="form.name" @change="form.validate('name')" />
                </FormField>
                <FormField id="price" label="Price" description="In-game currency. A new price only applies to future purchases." :error="form.errors.price" required v-slot="field">
                    <Input v-bind="field" v-model.number="form.price" type="number" min="1" @change="form.validate('price')" />
                </FormField>
                <FormField id="description" label="Description" :error="form.errors.description" v-slot="field">
                    <Textarea v-bind="field" v-model="form.description" @change="form.validate('description')" />
                </FormField>
                <FormField
                    id="is_listed"
                    label="For sale"
                    description="Hidden items cannot be bought. People who already bought them keep their perks."
                    :error="form.errors.is_listed"
                    v-slot="field"
                >
                    <input
                        :id="field.id"
                        v-model="form.is_listed"
                        :aria-invalid="field.ariaInvalid"
                        :aria-describedby="`${field.id}-description`"
                        type="checkbox"
                    >
                </FormField>
            </div>
        </FormSection>

        <FormSection title="Perks" description="Everything the buyer receives.">
            <div class="grid gap-4">
                <div
                    v-for="(perk, index) in form.perks"
                    :key="index"
                    class="grid items-start gap-4 sm:grid-cols-[1fr_1fr_auto]"
                >
                    <FormField :id="`perk-${index}`" label="Perk" :error="errors[`perks.${index}.perk_id`]" required v-slot="field">
                        <Select v-bind="field" v-model.number="perk.perk_id" placeholder="Select a perk">
                            <option v-for="option in props.perks" :key="option.id" :value="option.id">
                                {{ option.name }}
                            </option>
                        </Select>
                    </FormField>
                    <FormField
                        :id="`duration-${index}`"
                        label="Months"
                        description="Leave empty if it is permanent."
                        :error="errors[`perks.${index}.duration_months`]"
                        v-slot="field"
                    >
                        <Input v-bind="field" v-model.number="perk.duration_months" type="number" min="1" max="120" />
                    </FormField>
                    <OutlinedButton
                        class="sm:mt-6"
                        type="button"
                        variant="danger"
                        :disabled="form.perks.length === 1"
                        :aria-label="`Remove perk ${index + 1}`"
                        @click="form.perks.splice(index, 1)"
                    >
                        Remove
                    </OutlinedButton>
                </div>

                <div>
                    <OutlinedButton type="button" variant="secondary" @click="form.perks.push({ perk_id: '', duration_months: null })">
                        Add another perk
                    </OutlinedButton>
                </div>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update item' : 'Create item'"
            :cancel-href="Routes.manage.shopItems.list"
            :processing="form.processing"
            sticky
        />
    </form>
</template>
