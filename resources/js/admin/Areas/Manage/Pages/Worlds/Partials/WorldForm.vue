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
import { useUnsavedChangesWarning } from '../../../../../Components/Forms/useUnsavedChangesWarning'

interface Props {
    world?: App.Http.Data.MinecraftWorldData,
    method: 'post' | 'put',
    url: string,
}

interface WorldFormData {
    name: string,
    uuid: string,
}

const props = defineProps<Props>()

const form = useForm<WorldFormData>(() => props.method, () => props.url, {
    name: props.world?.name ?? '',
    uuid: props.world?.uuid ?? '',
})

const isEdit = computed(() => props.world != null)
useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.world && !form.processing) {
        form.delete(`/manage/minecraft/worlds/${props.world.id}`)
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="World Information"
            description="Match a world on the Minecraft server to the name players will see."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="name"
                    label="World name"
                    description="Shown publicly on player profiles."
                    :error="form.errors.name ?? undefined"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.name" @change="form.validate('name')" />
                </FormField>
                <FormField
                    id="uuid"
                    label="World UUID"
                    description="The world's UUID on the Minecraft server, including dashes."
                    :error="form.errors.uuid ?? undefined"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.uuid" @change="form.validate('uuid')" />
                </FormField>
            </div>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update world' : 'Create world'"
            :cancel-href="Routes.manage.worlds.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="isEdit"
            title="Delete world"
            description="Remove this world's name. Profiles will show its play time under 'Other worlds'. A world with no recorded activity is removed completely."
            confirm-message="This cannot be undone. Are you sure you want to delete this world?"
            confirm-title="Yes, delete world"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
