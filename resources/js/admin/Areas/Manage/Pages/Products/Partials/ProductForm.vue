<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'
import Input from '@/admin/Components/Ui/Input.vue'
import Textarea from '@/admin/Components/Ui/Textarea.vue'
import { Routes } from '@/admin/Navigation/Routes'

interface Props {
    product?: App.Http.Data.Admin.Manage.Shop.AdminProductData,
    method: 'post' | 'put',
    url: string,
}

interface ProductFormData {
    price_id: string,
    currency_amount: number | string,
    name: string,
    description: string,
    is_listed: boolean,
}

const props = defineProps<Props>()

const form = useForm<ProductFormData>(() => props.method, () => props.url, {
    price_id: props.product?.price_id ?? '',
    currency_amount: props.product?.currency_amount ?? '',
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    is_listed: props.product?.is_listed ?? false,
})

const isEdit = computed(() => props.product != null)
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

        <FormSection title="Pack Details" description="Shown to buyers in the shop.">
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField
                    id="price_id"
                    label="Stripe price ID"
                    :description="isEdit
                        ? `${props.product?.price ?? ''}. To change the price, hide this pack and create a new one.`
                        : 'A one-off price from the Stripe dashboard. It cannot be changed later.'"
                    :error="form.errors.price_id"
                    :required="!isEdit"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.price_id" placeholder="price_..." :disabled="isEdit" @change="form.validate('price_id')" />
                </FormField>
                <FormField
                    id="currency_amount"
                    label="In-game currency"
                    :description="isEdit ? 'To change the amount, hide this pack and create a new one.' : 'How much the buyer gets. It cannot be changed later.'"
                    :error="form.errors.currency_amount"
                    :required="!isEdit"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model.number="form.currency_amount" type="number" min="1" :disabled="isEdit" @change="form.validate('currency_amount')" />
                </FormField>
                <FormField id="name" label="Name" :error="form.errors.name" required v-slot="field">
                    <Input v-bind="field" v-model="form.name" @change="form.validate('name')" />
                </FormField>
                <FormField id="description" label="Description" :error="form.errors.description" v-slot="field">
                    <Textarea v-bind="field" v-model="form.description" @change="form.validate('description')" />
                </FormField>
                <FormField
                    id="is_listed"
                    label="For sale"
                    description="Hidden packs cannot be bought. People who already bought them keep their currency."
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

        <FormActions
            :submit-label="isEdit ? 'Update pack' : 'Create pack'"
            :cancel-href="Routes.manage.products.list"
            :processing="form.processing"
            sticky
        />
    </form>
</template>
