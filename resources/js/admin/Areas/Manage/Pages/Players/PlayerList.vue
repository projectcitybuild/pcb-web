<script setup lang="ts">
import { Routes } from '@/admin/Navigation/Routes'
import { Deferred, Head, useForm } from '@inertiajs/vue3'
import PlayerListTable from './Partials/PlayerListTable.vue'
import InfinitePagination from '@/admin/Components/Table/InfinitePagination.vue'
import SvgIcon from '@/admin/Components/Ui/SvgIcon.vue'
import TableSkeleton from '@/admin/Components/Table/TableSkeleton.vue'
import { computed, ref, watch } from 'vue'
import { Icons } from '@/admin/Components/Ui/SvgIcon.vue'
import usePermissions from '@/admin/Composables/usePermissions'
import PageHeader from '@/admin/Components/Page/PageHeader.vue'
import LinkButton from '@/admin/Components/Ui/LinkButton.vue'
import Input from '@/admin/Components/Ui/Input.vue'
import ListPage from '@/admin/Components/Page/ListPage.vue'
import OutlinedButton from '@/admin/Components/Ui/OutlinedButton.vue'

defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Players/PlayerList']>()

const { can } = usePermissions()

const query = ref({})
const itemCount = ref(0)

const form = useForm({
    alias: null,
    uuid: null,
})

const activeFilterCount = computed(() => [Boolean(form.alias), Boolean(form.uuid)].filter(Boolean).length)

watch(
    () => form,
    (form) => {
        query.value = {
            ...(form.alias ? { alias: form.alias } : {}),
            ...(form.uuid ? { uuid: form.uuid } : {}),
        }
    },
    { deep: true, }
)
</script>

<template>
    <Head title="Manage Players" />

    <div class="space-y-6">
        <PageHeader title="Players" description="Browse and manage Minecraft players.">
            <template #actions>
                <LinkButton v-if="can('web.manage.players.edit')" :href="Routes.manage.players.create" variant="primary">
                    <SvgIcon :svg="Icons.plus" />
                    Create Player
                </LinkButton>
            </template>
        </PageHeader>

    <section>

        <ListPage
            :count="players ? itemCount : undefined"
            :total="players?.total"
            count-label="players"
            :filter-count="activeFilterCount"
        >
            <template #filters>
                <div class="grid gap-4 sm:grid-cols-2">
                    <Input v-model="form.alias" id="alias" label="Alias" placeholder="Search aliases" />
                    <Input v-model="form.uuid" id="uuid" label="UUID" placeholder="Search UUIDs" />
                </div>
                <div class="mt-4 flex justify-end">
                    <OutlinedButton
                        variant="secondary"
                        :disabled="activeFilterCount === 0"
                        @click="form.reset()"
                    >
                        Clear filters
                    </OutlinedButton>
                </div>
            </template>

            <Deferred data="players">
                <template #fallback>
                    <TableSkeleton />
                </template>

                <InfinitePagination
                    :initial="players"
                    :query="query"
                    :sort="sort"
                    :direction="direction"
                    v-model:count="itemCount"
                    v-slot="source"
                >
                    <PlayerListTable
                        :players="source.data"
                        :sort="source.sort"
                        :direction="source.direction"
                        :on-sort="source.onSort"
                    />
                </InfinitePagination>
            </Deferred>
        </ListPage>
    </section>
    </div>
</template>
