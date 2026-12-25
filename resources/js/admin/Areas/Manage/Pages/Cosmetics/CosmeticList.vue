<script setup lang="ts">
import { Deferred, Head } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import CosmeticListTable from './Partials/CosmeticListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import Select from '@/admin/Components/Ui/Select.vue'
import { Routes } from '@/admin/Navigation/Routes'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Cosmetics/CosmeticList']>()

const itemCount = ref(0)
const slot = ref('')
const query = computed(() => ({ slot: slot.value || null }))

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Cosmetics" />

    <div class="space-y-6">
        <PageHeader title="Cosmetics" description="Design the effects that perks can give to players.">
            <template #actions>
                <LinkButton
                    v-if="can('web.manage.shop.edit')"
                    :href="Routes.manage.cosmetics.create"
                    variant="primary"
                >
                    <SvgIcon :svg="Icons.plus" aria-hidden="true" />
                    Create Cosmetic
                </LinkButton>
            </template>
        </PageHeader>

        <Select v-model="slot" aria-label="Type" class="sm:max-w-64">
            <option value="">All types</option>
            <option v-for="option in slots" :key="option.value" :value="option.value">{{ option.label }}</option>
        </Select>

        <ListPage
            :count="cosmetics ? itemCount : undefined"
            :total="cosmetics?.total"
            count-label="cosmetics"
        >
            <Deferred data="cosmetics">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="cosmetics"
                    :query="query"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <CosmeticListTable
                        :cosmetics="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </div>
</template>
