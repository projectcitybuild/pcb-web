<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import Card from '@/admin/Components/Ui/Card.vue'
import ManageFormPage from '@/admin/Components/Page/ManageFormPage.vue'
import ErrorAlert from '@/admin/Components/Ui/ErrorAlert.vue'
import BooleanCheck from '@/admin/Components/Ui/BooleanCheck.vue'
import FilledButton from '@/admin/Components/Ui/FilledButton.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Accounts/AccountBadgeSelect']>()

const form = useForm({
    account_badge_ids: props.account_badge_ids,
})

const fields = [
    { key: 'select', label: 'Select' },
    { key: 'id', label: 'ID' },
    { key: 'display_name', label: 'Display Name' },
    { key: 'unicode_icon', label: 'Unicode Icon' },
    { key: 'list_hidden', label: 'Hidden in List?' },
]

function submit() {
    form.put('/manage/accounts/' + props.account_id + '/badges')
}

function toggleBadge(badge: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData): void {
    form.account_badge_ids = form.account_badge_ids.includes(badge.id)
        ? form.account_badge_ids.filter(id => id !== badge.id)
        : [...form.account_badge_ids, badge.id]
}
</script>

<template>
    <ManageFormPage title="Account Badges" description="Choose the badges assigned to this account." :framed="false">
        <template #actions>
            <FilledButton
                variant="primary"
                @click="submit"
                :disabled="!form.isDirty"
            >
                Update
            </FilledButton>
        </template>

        <section class="mt-4">
            <Card padding="none">
            <ErrorAlert v-if="form.hasErrors" :errors="form.errors" class="mb-4"/>

            <DataTable :fields="fields" :rows="badges" :on-select="toggleBadge" :empty-icon="Icons.badges">
                <template #select="{ item }">
                    <input
                        v-model="form.account_badge_ids"
                        :value="item.id"
                        :id="'badge-' + item.id"
                        :aria-label="`Select ${item.display_name}`"
                        type="checkbox"
                        @click.stop
                    />
                </template>
                <template #list_hidden="{ item }">
                    <BooleanCheck :value="item.list_hidden" />
                </template>
            </DataTable>
            </Card>
        </section>
    </ManageFormPage>
</template>
