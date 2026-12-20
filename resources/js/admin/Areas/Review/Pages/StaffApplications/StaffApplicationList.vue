<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { computed } from 'vue'
import InfinitePagination from '../../../../Components/InfinitePagination.vue'
import StaffApplicationListItems from './Partials/StaffApplicationListItems.vue'
import CardListSkeleton from '../../../../Components/CardListSkeleton.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import StatusFilterLinks from '../../../../Components/StatusFilterLinks.vue'
import { Routes } from '../../../../Navigation/Routes'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['review/StaffApplications/StaffApplicationList']>()

// Kept as a computed so the query keeps the same reference across re-renders;
// InfinitePagination resets its list whenever the query reference changes.
const applicationsQuery = computed(() => props.filters.status ? { status: props.filters.status } : undefined)
</script>

<template>
    <Head title="Staff Applications" />

    <div class="space-y-4">
        <PageHeader
            title="Staff Applications"
            description="Review applications to join the staff team."
        />

        <StatusFilterLinks
            :href="Routes.review.staffApplications.list"
            :status="filters.status"
            ariaLabel="Filter staff applications"
            all-label="All applications"
        />

        <section aria-label="Staff application review queue">
            <Deferred data="applications">
                <template #fallback>
                    <CardListSkeleton />
                </template>

                <InfinitePagination
                    skeleton="cards"
                    :key="filters.status || 'all'"
                    :initial="applications"
                    :query="applicationsQuery"
                    v-slot="source"
                >
                    <StaffApplicationListItems :applications="source.data"/>
                </InfinitePagination>
            </Deferred>
        </section>
    </div>
</template>
