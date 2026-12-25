<script setup lang="ts">
import { IconAward } from '@tabler/icons-vue'
import DataTable from '../../../../resources/js/admin/Components/Table/DataTable.vue'
import InfinitePagination from '../../../../resources/js/admin/Components/Table/InfinitePagination.vue'

type Row = { id: number, name: string }

const props = defineProps<{ skeleton?: 'table' | 'cards', withFirstPage?: boolean }>()

const path = '/visual-test-list'
const firstPage = {
    data: [{ id: 1, name: 'Founding Member' }, { id: 2, name: 'Event Winner' }],
    path,
    next_page_url: `${path}?page=2`,
    current_page: 1,
    total: 3,
}
</script>

<template>
    <!-- The marker that loads the next page sits 8rem above the end of the list. The space stands in for the page header, which keeps it on screen. -->
    <div class="pt-32">
        <InfinitePagination
            v-slot="{ data }"
            :path="path"
            :initial="props.withFirstPage ? firstPage : undefined"
            :skeleton="props.skeleton"
        >
            <DataTable :fields="[{ key: 'name', label: 'Name' }]" :rows="data as Row[]" :empty-icon="IconAward" />
        </InfinitePagination>
    </div>
</template>
