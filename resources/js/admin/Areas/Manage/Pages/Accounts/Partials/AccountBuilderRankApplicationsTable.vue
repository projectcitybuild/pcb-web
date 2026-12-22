<script setup lang="ts">
import { Routes } from '../../../../../Navigation/Routes'
import InfinitePagination from '../../../../../Components/InfinitePagination.vue'
import OutlinedButton from '../../../../../Components/OutlinedButton.vue'
import { ApplicationStatus } from '../../../../../../generated/openapi-enums'
import Pill from '../../../../../Components/Pill.vue'
import DataTable from '../../../../../Components/DataTable.vue'
import { Icons } from '../../../../../Components/SvgIcon.vue'
import RelativeTime from '../../../../../Components/RelativeTime.vue'

interface Props {
    account_id: number,
}
defineProps<Props>()

const fields = [
    { key: 'id', label: 'ID' },
    { key: 'status', label: 'Status' },
    { key: 'current_builder_rank', label: 'Current Build Rank' },
    { key: 'created_at', label: 'Created At' },
]
</script>

<template>
    <!-- @vue-generic {App.Http.Data.AdminBuilderRankApplicationData} -->
    <InfinitePagination
        :path="'/manage/accounts/' + account_id + '/builder-ranks'"
        v-slot="source"
        class="overflow-x-auto"
    >
        <DataTable :fields="fields" :rows="source.data" :empty-icon="Icons.cube">
            <template #status="{ item }">
                <Pill dot v-if="item.status === ApplicationStatus.pending">Pending</Pill>
                <Pill dot v-if="item.status === ApplicationStatus.denied" variant="danger">Denied</Pill>
                <Pill dot v-if="item.status === ApplicationStatus.approved" variant="success">Approved</Pill>
            </template>
            <template #created_at="{ item }">
                <RelativeTime :value="item.created_at" />
            </template>
            <template #actions="{ item }">
                <a :href="Routes.review.builderRanks.show(item.id)">
                    <OutlinedButton variant="secondary" size="sm">View</OutlinedButton>
                </a>
            </template>
        </DataTable>
    </InfinitePagination>
</template>
