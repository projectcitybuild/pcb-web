<script setup lang="ts">
import { Icons } from '../../../../../Components/SvgIcon.vue'
import DataTable from '../../../../../Components/DataTable.vue'

interface Props {
    permissions: App.Http.Data.AdminPermissionData[],
}
const props = defineProps<Props>()

const fields = [
    { key: 'name', label: 'Name' },
]
</script>

<template>
    <DataTable :fields="fields" :rows="props.permissions" :empty-icon="Icons.permissions" />
</template>
