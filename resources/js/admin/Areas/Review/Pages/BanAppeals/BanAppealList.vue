<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import { Paginated } from '../../../../Data/Paginated'
import BanAppealListItems from './Partials/BanAppealListItems.vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import CardListSkeleton from '../../../../Components/CardListSkeleton.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import StatusFilterLinks from '../../../../Components/StatusFilterLinks.vue'
import { Routes } from '../../../../Navigation/Routes'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/BanAppeals/BanAppealList']>()

// Kept as a computed so the query keeps the same reference across re-renders;
// InfinitePagination resets its list whenever the query reference changes.
const banAppealsQuery = computed(() => props.filters.status ? { status: props.filters.status } : undefined)
</script>

<template>
    <Head title="Ban Appeals" />

    <div class="space-y-4">
        <PageHeader
            title="Ban Appeals"
            description="Review player requests and follow up on their ban."
        />


        <StatusFilterLinks
            :href="Routes.review.banAppeals.list"
            :status="filters.status"
            ariaLabel="Filter ban appeals"
            all-label="All appeals"
        />

        <section aria-label="Ban appeal review queue">
            <Deferred data="banAppeals">
                <template #fallback>
                    <CardListSkeleton />
                </template>

                <InfinitePagination
                    skeleton="cards"
                    :key="filters.status || 'all'"
                    :initial="banAppeals"
                    :query="banAppealsQuery"
                    v-slot="source"
                >
                    <BanAppealListItems :banAppeals="source.data"/>
                </InfinitePagination>
            </Deferred>
        </section>
    </div>
</template>
