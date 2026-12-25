<script setup lang="ts">
import { IconAward } from '@tabler/icons-vue'
import DataTable from '../../../../resources/js/admin/Components/Table/DataTable.vue'
import BooleanCheck from '../../../../resources/js/admin/Components/Ui/BooleanCheck.vue'
import OutlinedButton from '../../../../resources/js/admin/Components/Ui/OutlinedButton.vue'

const props = defineProps<{ empty?: boolean }>()

const fields = [
    { key: 'name', label: 'Name' },
    { key: 'owner.alias', label: 'Owner', sortable: false },
    { key: 'visible', label: 'Visible' },
    { key: 'expires_at', label: 'Expires', type: 'datetime' as const, emptyLabel: 'Never' },
]
const rows = [
    { id: 1, name: 'Founding Member', owner: { alias: 'Notch' }, visible: true, expires_at: '2026-01-18T12:00:00Z' },
    { id: 2, name: 'Event Winner', owner: { alias: 'jeb_' }, visible: false, expires_at: '2027-06-01T12:00:00Z' },
    { id: 3, name: 'Staff Alumni', owner: null, visible: true, expires_at: null },
]
</script>

<template>
    <DataTable
        :fields="fields"
        :rows="props.empty ? [] : rows"
        :empty-icon="IconAward"
        empty-message="No badges found"
        empty-description="Try a different filter."
        show-index
        sort="name"
        direction="asc"
        :on-sort="() => undefined"
        :on-select="() => undefined"
    >
        <template #visible="{ item }">
            <BooleanCheck :value="item.visible" />
        </template>
        <template #actions>
            <OutlinedButton variant="secondary">Edit</OutlinedButton>
        </template>
    </DataTable>
</template>
