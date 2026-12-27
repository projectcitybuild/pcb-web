<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import FormActions from '@/admin/Components/Forms/FormActions.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import DangerZone from '@/admin/Components/Forms/DangerZone.vue'
import MiniMessageInput from '@/admin/Components/Forms/MiniMessageInput.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'
import Input from '@/admin/Components/Ui/Input.vue'
import Select from '@/admin/Components/Ui/Select.vue'

interface Props {
    role?: App.Http.Data.Admin.Manage.Roles.AdminRoleData,
    method: 'post' | 'put',
    url: string,
}

interface RoleFormData {
    name: string,
    alias: string,
    minecraft_name: string,
    minecraft_display_name: string,
    minecraft_hover_text: string,
    is_admin: boolean,
    is_default: boolean,
    role_type: string,
    display_priority: number | string,
    additional_homes: number | string,
    created_at: Date,
}

const props = defineProps<Props>()
const page = usePage()

const form = useForm<RoleFormData>(() => props.method, () => props.url, {
    name: props.role?.name ?? '',
    alias: props.role?.alias ?? '',
    minecraft_name: props.role?.minecraft_name ?? '',
    minecraft_display_name: props.role?.minecraft_display_name ?? '',
    minecraft_hover_text: props.role?.minecraft_hover_text ?? '',
    is_admin: props.role?.is_admin ?? false,
    is_default: props.role?.is_default ?? false,
    role_type: props.role?.role_type ?? 'build',
    display_priority: props.role?.display_priority ?? 0,
    additional_homes: props.role?.additional_homes ?? 0,
    created_at: new Date(),
})

const isEdit = computed(() => props.role != null)
const canDelete = computed(() => props.role != null && (page.props.is_admin
    || (!props.role.is_admin && props.role.role_type !== 'staff' && props.role.permissions_count === 0)))
const isTypeLocked = computed(() => props.role?.role_type === 'staff' && !page.props.is_admin)
useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.submit()
    }
}

function destroy(): void {
    if (props.role && !form.processing) {
        form.delete(`/manage/roles/${props.role.id}`)
    }
}
</script>

<template>
    <form class="grid gap-6" @submit.prevent="submit">
        <FormErrorSummary :errors="form.errors" />

        <FormSection
            title="General Information"
            description="Set the role's internal identity and type."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <FormField
                    id="name"
                    label="Name"
                    description="Internal role name used to identify it in Manage."
                    :error="form.errors.name"
                    required
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.name" @change="form.validate('name')" />
                </FormField>
                <FormField
                    id="alias"
                    label="Alias"
                    description="Optional short name shown in places with limited space."
                    :error="form.errors.alias"
                    v-slot="field"
                >
                    <Input v-bind="field" v-model="form.alias" @change="form.validate('alias')" />
                </FormField>
                <FormField
                    id="role_type"
                    label="Role type"
                    :description="page.props.is_admin ? undefined : 'Only administrators can change a role to or from Staff.'"
                    :error="form.errors.role_type"
                    required
                    v-slot="field"
                >
                    <Select v-bind="field" v-model="form.role_type" :disabled="isTypeLocked" @change="form.validate('role_type')">
                        <option value="build">Build</option>
                        <option value="trust">Trust</option>
                        <option value="donor">Donor</option>
                        <option value="staff" :disabled="!page.props.is_admin">Staff</option>
                    </Select>
                </FormField>
            </div>
        </FormSection>

        <FormSection
            title="Minecraft Integration"
            description="Configure how this role is represented on the Minecraft server."
        >
            <FormField
                id="minecraft_name"
                label="Minecraft group name"
                :description="page.props.is_admin
                    ? 'The permission-system group name this role is linked to (for example, in LuckPerms).'
                    : 'The permission-system group name this role is linked to. Only administrators can change it.'"
                :error="form.errors.minecraft_name"
                v-slot="field"
            >
                <Input v-bind="field" v-model="form.minecraft_name" :disabled="!page.props.is_admin" @change="form.validate('minecraft_name')" />
            </FormField>
            <MiniMessageInput
                id="minecraft_display_name"
                v-model="form.minecraft_display_name"
                label="Minecraft display name"
                description="The text shown for this role in chat. Supports MiniMessage formatting."
                :error="form.errors.minecraft_display_name"
                placeholder="<blue>[A]</blue>"
                preview-placeholder="[Role]"
            />
            <MiniMessageInput
                id="minecraft_hover_text"
                v-model="form.minecraft_hover_text"
                label="Minecraft hover text"
                description="The text shown when a player hovers over the display name. Supports MiniMessage formatting."
                :error="form.errors.minecraft_hover_text"
                placeholder="Architect"
            />
        </FormSection>

        <FormSection
            title="Benefits"
            description="Set the additional Minecraft homes granted by this role."
        >
            <FormField
                id="additional_homes"
                label="Additional homes"
                description="Number of extra homes granted to members of this role."
                :error="form.errors.additional_homes"
                v-slot="field"
            >
                <Input v-bind="field" v-model="form.additional_homes" @change="form.validate('additional_homes')" type="number" min="0" step="1" />
            </FormField>
        </FormSection>

        <FormSection
            title="Display Settings"
            description="Control which role is displayed when a player has several roles of the same type."
        >
            <FormField
                id="display_priority"
                label="Display priority"
                description="The role with the highest priority is displayed. Use a unique value among roles of the same type."
                :error="form.errors.display_priority"
                v-slot="field"
            >
                <Input v-bind="field" v-model="form.display_priority" @change="form.validate('display_priority')" type="number" step="1" />
            </FormField>
        </FormSection>

        <FormActions
            :submit-label="isEdit ? 'Update role' : 'Create role'"
            :cancel-href="Routes.manage.roles.list"
            :processing="form.processing"
            sticky
        />

        <DangerZone
            v-if="canDelete"
            title="Delete role"
            description="Permanently remove this role. This does not perform any other account or permission changes."
            confirm-message="This cannot be undone. Are you sure you want to delete this role?"
            confirm-title="Yes, delete role"
            :disabled="form.processing"
            @confirm="destroy"
        />
    </form>
</template>
