<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import { useForm } from '@inertiajs/vue3'
import { computed } from 'vue'
import Textarea from '../../../../../Components/Textarea.vue'
import DangerZone from '../../../../../Components/Forms/DangerZone.vue'
import FormActions from '../../../../../Components/Forms/FormActions.vue'
import FormErrorSummary from '../../../../../Components/Forms/FormErrorSummary.vue'
import FormField from '../../../../../Components/Forms/FormField.vue'
import FormSection from '../../../../../Components/Forms/FormSection.vue'
import Input from '../../../../../Components/Input.vue'
import { useUnsavedChangesWarning } from '../../../../../Components/Forms/useUnsavedChangesWarning'

interface Props {
    event?: App.Http.Data.AdminEventData,
    method: 'post' | 'put',
    url: string,
}

interface EventFormData {
    title: string,
    description: string,
    starts_on: string,
    ends_on: string,
}

const props = defineProps<Props>()

const form = useForm<EventFormData>(() => props.method, () => props.url, {
    title: props.event?.title ?? '',
    description: props.event?.description ?? '',
    starts_on: props.event?.starts_on ?? '',
    ends_on: props.event?.ends_on ?? '',
})

const isEdit = computed(() => props.event != null)
useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.event && !form.processing) {
        form.delete(Routes.manage.events.delete(props.event.id))
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="Event Details"
            description="Name the event and say when it runs."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="title"
                    label="Title"
                    :error="form.errors.title"
                    required
                    class="sm:col-span-2"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.title" placeholder="eg. Summer Build-Off 2026" @change="form.validate('title')" />
                </FormField>
                <FormField
                    id="starts_on"
                    label="Start date"
                    :error="form.errors.starts_on"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.starts_on" type="date" @change="form.validate('starts_on')" />
                </FormField>
                <FormField
                    id="ends_on"
                    label="End date"
                    description="The last day of the event."
                    :error="form.errors.ends_on"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.ends_on" type="date" :min="form.starts_on || undefined" @change="form.validate('ends_on')" />
                </FormField>
                <FormField
                    id="description"
                    label="Description"
                    :error="form.errors.description"
                    class="sm:col-span-2"
                    v-slot="field"
                >
                    <Textarea v-bind="field" v-model="form.description" @change="form.validate('description')" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update event' : 'Create event'"
            :cancel-href="Routes.manage.events.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="isEdit"
            title="Delete event"
            description="Permanently remove this event. An event that has trophies cannot be deleted."
            confirm-message="This cannot be undone."
            confirm-title="Yes, Delete It"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
