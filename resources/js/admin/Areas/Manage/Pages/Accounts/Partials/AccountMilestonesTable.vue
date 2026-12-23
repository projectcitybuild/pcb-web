<script setup lang="ts">
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'

interface Props {
    milestones: App.Http.Data.AdminAccountMilestoneData[],
}
defineProps<Props>()

const fields = [
    { key: 'display_name', label: 'Display Name' },
    { key: 'unicode_icon', label: 'Unicode Icon' },
    { key: 'type_label', label: 'Type' },
    { key: 'requirement', label: 'Requirement' },
    { key: 'reached_at', label: 'Reached', type: 'datetime' as const },
]
</script>

<template>
    <DataTable
        :fields="fields"
        :rows="milestones"
        empty-message="No milestones reached"
        :empty-icon="Icons.hourglass"
    />
</template>
