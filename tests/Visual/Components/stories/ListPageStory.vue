<script setup lang="ts">
import { IconAward } from '@tabler/icons-vue'
import ListPage from '../../../../resources/js/admin/Components/Page/ListPage.vue'
import DataTable from '../../../../resources/js/admin/Components/Table/DataTable.vue'
import Button from '../../../../resources/js/admin/Components/Ui/Button.vue'
import Input from '../../../../resources/js/admin/Components/Ui/Input.vue'
</script>

<template>
    <ListPage :count="2" :total="40" count-label="badges" :filter-count="3">
        <template #controls>
            <Button>Create</Button>
        </template>
        <template #filters>
            <Input label="Name" model-value="Member" />
        </template>
        <DataTable :fields="[{ key: 'name', label: 'Name' }]" :rows="[{ id: 1, name: 'Founding Member' }, { id: 2, name: 'New Member' }]" :empty-icon="IconAward" />
        <template #footer>
            Page 1 of 20
        </template>
    </ListPage>
</template>
