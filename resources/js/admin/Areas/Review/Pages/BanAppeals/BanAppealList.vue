<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { Paginated } from '../../../../Data/Paginated'
import BanAppealListItems from './Partials/BanAppealListItems.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SuccessAlert from '../../../../Components/SuccessAlert.vue'
import SpinnerRow from '../../../../Components/SpinnerRow.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import StatusFilterLinks from '../../../../Components/StatusFilterLinks.vue'
import { Routes } from '../../../../Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/BanAppeals/BanAppealList']>()
</script>

<template>
    <Head title="Ban Appeals" />

    <div class="space-y-4">
        <PageHeader
            title="Ban Appeals"
            description="Review player requests and follow up on their ban."
        />

        <SuccessAlert v-if="success" :message="success" />

        <StatusFilterLinks
            :href="Routes.review.banAppeals.list"
            :status="filters.status"
            ariaLabel="Filter ban appeals"
            all-label="All appeals"
        />

        <section aria-label="Ban appeal review queue">
            <Deferred data="banAppeals">
                <template #fallback>
                    <SpinnerRow />
                </template>

                <InfinitePagination
                    :key="filters.status || 'all'"
                    :initial="banAppeals"
                    :query="filters.status ? { status: filters.status } : undefined"
                    v-slot="source"
                >
                    <BanAppealListItems :banAppeals="source.data"/>
                </InfinitePagination>
            </Deferred>
        </section>
    </div>
</template>
