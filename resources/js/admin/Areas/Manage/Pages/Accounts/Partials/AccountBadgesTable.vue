<script setup lang="ts">
import BooleanCheck from '@/admin/Components/Ui/BooleanCheck.vue'
import DataTable from '@/admin/Components/Table/DataTable.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'

interface Props {
    badges: App.Http.Data.Admin.Manage.Accounts.AdminAccountBadgeData[],
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'display_name', label: 'Display Name' },
    { key: 'unicode_icon', label: 'Unicode Icon' },
]
</script>

<template>
    <DataTable
        :fields="fields"
        :rows="badges"
        empty-message="No badges assigned"
        :empty-icon="Icons.badges"
    />
</template>
