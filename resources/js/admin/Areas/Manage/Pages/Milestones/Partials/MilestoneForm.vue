<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import DangerZone from '@/admin/Components/Forms/DangerZone.vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'

interface Props {
    milestone?: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneData,
    types: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneTypeData[],
    method: 'post' | 'put',
    url: string,
}

interface MilestoneFormData {
    type: App.Http.Data.Admin.Manage.Milestones.AdminMilestoneTypeData['value'],
    threshold: number | string,
    display_name: string,
    unicode_icon: string,
}

const props = defineProps<Props>()

const form = useForm<MilestoneFormData>(() => props.method, () => props.url, {
    type: props.milestone?.type ?? props.types[0].value,
    threshold: props.milestone?.threshold ?? '',
    display_name: props.milestone?.display_name ?? '',
    unicode_icon: props.milestone?.unicode_icon ?? '',
})

const isEdit = computed(() => props.milestone != null)
const isLocked = computed(() => (props.milestone?.accounts_count ?? 0) > 0)
const selectedType = computed(() => props.types.find((type) => type.value === form.type))
useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.milestone && !form.processing) {
        form.delete(Routes.manage.milestones.delete(props.milestone.id))
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="Requirement"
            :description="isLocked
                ? 'This cannot be changed, because accounts have already reached the milestone.'
                : 'Choose what is measured and how much is needed. This cannot be changed once an account has reached the milestone.'"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="type"
                    label="Type"
                    :error="form.errors.type"
                    required
                    v-slot="field"
                >
                    <Select v-bind="field" v-model="form.type" :disabled="isLocked" @change="form.validate('type')">
                        <option v-for="type in props.types" :key="type.value" :value="type.value">
                            {{ type.label }}
                        </option>
                    </Select>
                </FormField>
                <FormField
                    id="threshold"
                    :label="`Number of ${selectedType?.unit}`"
                    :error="form.errors.threshold"
                    required
                    v-slot="field"
                >
                    <Input
                        v-bind="field"
                        v-model="form.threshold"
                        type="number"
                        min="1"
                        :max="selectedType?.max_threshold"
                        :disabled="isLocked"
                        @change="form.validate('threshold')"
                    />
                </FormField>
            </div>
        </FormSection>

        <FormSection
            title="Appearance"
            description="Set how the milestone is shown to players."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="display_name"
                    label="Name"
                    :error="form.errors.display_name"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.display_name" placeholder="eg. 5 years on PCB" @change="form.validate('display_name')" />
                </FormField>
                <FormField
                    id="unicode_icon"
                    label="Unicode icon"
                    description="Plain characters or an emoji."
                    :error="form.errors.unicode_icon"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.unicode_icon" placeholder="⌚" @change="form.validate('unicode_icon')" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update milestone' : 'Create milestone'"
            :cancel-href="Routes.manage.milestones.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="isEdit"
            title="Delete milestone"
            description="Permanently remove this milestone from every account that has reached it."
            confirm-message="This cannot be undone."
            confirm-title="Yes, Delete It"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
