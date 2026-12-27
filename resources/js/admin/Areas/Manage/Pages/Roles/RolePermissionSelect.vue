<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import Card from '@/admin/Components/Ui/Card.vue'
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import FormErrorSummary from '@/admin/Components/Forms/FormErrorSummary.vue'
import FormField from '@/admin/Components/Forms/FormField.vue'
import FormNotice from '@/admin/Components/Forms/FormNotice.vue'
import FormSection from '@/admin/Components/Forms/FormSection.vue'
import { useUnsavedChangesWarning } from '@/admin/Components/Forms/useUnsavedChangesWarning'
import FilledButton from '@/admin/Components/Ui/FilledButton.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import Table from '@/admin/Components/Table/Table.vue'
import TableCell from '@/admin/Components/Table/TableCell.vue'
import TableHead from '@/admin/Components/Table/TableHead.vue'
import TableRow from '@/admin/Components/Table/TableRow.vue'

interface PermissionGroup {
    name: string,
    permissions: App.Http.Data.Admin.Manage.Permissions.AdminPermissionData[],
}

const props = defineProps<AdminPageProps<'manage/Roles/RolePermissionSelect'>>()
const form = useForm({
    role_permissions: props.role_permissions,
})
const search = ref('')

const filteredPermissions = computed(() => {
    const query = search.value.trim().toLowerCase()

    return props.available_permissions.filter(permission => permission.name.toLowerCase().includes(query))
})
const permissionGroups = computed<PermissionGroup[]>(() => {
    const groups = new Map<string, App.Http.Data.Admin.Manage.Permissions.AdminPermissionData[]>()

    for (const permission of filteredPermissions.value) {
        const segments = permission.name.split('.')
        const category = segments[0] === 'web' && segments[1] === 'manage'
            ? segments[2] ?? 'other'
            : 'other'
        const permissions = groups.get(category) ?? []

        permissions.push(permission)
        groups.set(category, permissions)
    }

    return Array.from(groups, ([category, permissions]) => ({
        name: category
            .replace(/_/g, ' ')
            .replace(/\b\w/g, character => character.toUpperCase()),
        permissions,
    }))
})
const selectedCount = computed(() => form.role_permissions.length)
const allSelected = computed(() => props.available_permissions.length > 0
    && selectedCount.value === props.available_permissions.length)

useUnsavedChangesWarning(form)

function submit(): void {
    if (!form.processing) {
        form.put(`/manage/roles/${props.role_id}/permissions`)
    }
}

function selectAll(): void {
    form.role_permissions = props.available_permissions.map(permission => permission.name)
}

function deselectAll(): void {
    form.role_permissions = []
}
</script>

<template>
    <ManageFormPage
        title="Role Permissions"
        :description="is_admin
            ? 'Choose the permissions granted by this role.'
            : 'The permissions granted by this role. Only administrators can change them.'"
        :framed="false"
    >
        <template #actions>
            <FilledButton
                v-if="is_admin"
                variant="primary"
                :loading="form.processing"
                :disabled="!form.isDirty"
                @click="submit"
            >
                Save permissions
            </FilledButton>
        </template>

        <div class="grid gap-6 xl:grid-cols-[minmax(16rem,0.7fr)_minmax(0,1.8fr)]">
            <aside class="grid content-start gap-4">
                <Card padding="md">
                    <p class="text-sm text-muted">
                        Roles do not inherit permissions assigned to other roles.
                    </p>
                    <p class="mt-3 text-sm font-medium text-foreground" aria-live="polite">
                        {{ selectedCount }} of {{ available_permissions.length }} permissions selected
                    </p>
                </Card>

                <div v-if="is_admin" class="grid gap-2 sm:grid-cols-2 xl:grid-cols-1">
                    <FilledButton
                        variant="secondary"
                        type="button"
                        :disabled="allSelected"
                        @click="selectAll"
                    >
                        Select all permissions
                    </FilledButton>
                    <FilledButton
                        variant="secondary"
                        type="button"
                        :disabled="selectedCount === 0"
                        @click="deselectAll"
                    >
                        Deselect all permissions
                    </FilledButton>
                </div>
            </aside>

            <section class="grid min-w-0 gap-4">
                <FormErrorSummary :errors="form.errors" />
                <FormNotice v-if="success || form.recentlySuccessful" type="success">
                    {{ success || 'Permissions saved successfully.' }}
                </FormNotice>

                <FormSection
                    title="Available permissions"
                    description="Filter by permission name to find what this role grants."
                    framed
                >
                    <FormField id="permission-search" label="Filter permissions">
                        <Input
                            id="permission-search"
                            v-model="search"
                            type="search"
                            placeholder="Search permissions..."
                        />
                    </FormField>

                    <p v-if="filteredPermissions.length === 0" class="rounded-md bg-surface-muted p-4 text-sm text-muted">
                        No permissions match this search.
                    </p>

                    <div v-for="group in permissionGroups" :key="group.name" class="grid gap-3">
                        <h3 class="text-sm font-semibold text-foreground">{{ group.name }}</h3>
                        <Card padding="none">
                            <Table>
                                <template #header>
                                    <TableRow :hoverable="false">
                                        <TableHead align="center">Select</TableHead>
                                        <TableHead>Permission</TableHead>
                                    </TableRow>
                                </template>
                                <TableRow v-for="permission in group.permissions" :key="permission.name">
                                    <TableCell align="center">
                                        <input
                                            v-model="form.role_permissions"
                                            :value="permission.name"
                                            :id="`permission-${permission.name}`"
                                            type="checkbox"
                                            :disabled="!is_admin"
                                        >
                                    </TableCell>
                                    <TableCell>
                                        <label :for="`permission-${permission.name}`" class="cursor-pointer break-all text-foreground">
                                            {{ permission.name }}
                                        </label>
                                    </TableCell>
                                </TableRow>
                            </Table>
                        </Card>
                    </div>
                </FormSection>
            </section>
        </div>
    </ManageFormPage>
</template>
