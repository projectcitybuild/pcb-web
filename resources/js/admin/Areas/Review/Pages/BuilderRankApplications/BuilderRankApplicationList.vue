<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import SuccessAlert from '../../../../Components/SuccessAlert.vue'
import BuilderRankApplicationListItems from './Partials/BuilderRankApplicationListItems.vue'
import SpinnerRow from '../../../../Components/SpinnerRow.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import StatusFilterLinks from '../../../../Components/StatusFilterLinks.vue'
import { Routes } from '../../../../Navigation/Routes'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/BuilderRankApplications/BuilderRankApplicationList']>()

// Kept as a computed so the query keeps the same reference across re-renders;
// InfinitePagination resets its list whenever the query reference changes.
const applicationsQuery = computed(() => props.filters.status ? { status: props.filters.status } : undefined)
</script>

<template>
    <Head title="Builder Rank Applications" />

    <div class="space-y-4">
        <PageHeader
            title="Builder Rank Applications"
            description="Review builder applications and the applicant's submitted work."
        />

        <SuccessAlert v-if="success" :message="success" />

        <StatusFilterLinks
            :href="Routes.review.builderRanks.list"
            :status="filters.status"
            ariaLabel="Filter builder applications"
            all-label="All applications"
        />

        <section aria-label="Builder application review queue">
                <Deferred data="applications">
                    <template #fallback>
                        <SpinnerRow />
                    </template>

                    <InfinitePagination
                        :key="filters.status || 'all'"
                        :initial="applications"
                        :query="applicationsQuery"
                        v-slot="source"
                    >
                        <BuilderRankApplicationListItems :applications="source.data"/>
                    </InfinitePagination>
                </Deferred>
        </section>
    </div>
</template>
