<script setup lang="ts">
import { Routes } from '../../../../Navigation/Routes'
import { Head } from '@inertiajs/vue3'
import ServerTokenListTable from './Partials/ServerTokenListTable.vue'
import SuccessAlert from '../../../../Components/SuccessAlert.vue'
import SvgIcon from '../../../../Components/SvgIcon.vue'
import { Icons } from '../../../../Components/SvgIcon.vue'
import usePermissions from '../../../../Composables/usePermissions'
import PageHeader from '../../../../Components/PageHeader.vue'
import LinkButton from '../../../../Components/LinkButton.vue'
import { useServerListSorting } from '../../../../Composables/useTableSorting'
import ListPage from '../../../../Components/ListPage.vue'
import CopyIconButton from '../../../../Components/CopyIconButton.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/ServerTokens/ServerTokensList']>()
const onSort = useServerListSorting(() => ({ sort: props.sort, direction: props.direction }))

const { can } = usePermissions()
</script>

<template>
    <Head title="Manage Server Tokens"/>

    <div class="space-y-6">
    <PageHeader title="Server Tokens" description="Manage credentials used by trusted applications to access the PCB API.">
        <template #actions>
            <LinkButton v-if="can('web.manage.server_tokens.edit')" :href="Routes.manage.serverTokens.create" variant="primary">
                <SvgIcon :svg="Icons.plus" />
                Create Token
            </LinkButton>
        </template>
    </PageHeader>

    <section>
        <SuccessAlert v-if="success" :message="success" class="mb-4"/>
        <div v-if="props.revealed_token" class="mb-4 rounded-lg border border-warning bg-warning-soft p-4 text-sm text-foreground">
            <p class="font-semibold">Copy this token now. It won't be shown again.</p>
            <div class="mt-2 flex items-start gap-2">
                <code class="min-w-0 flex-1 select-all break-all font-mono">{{ props.revealed_token }}</code>
                <CopyIconButton :text="props.revealed_token" label="server token" />
            </div>
        </div>
        <ListPage :count="props.tokens.length" count-label="tokens">
            <ServerTokenListTable
                :tokens="props.tokens"
                :sort="props.sort"
                :direction="props.direction"
                :on-sort="onSort"
            />
        </ListPage>
    </section>
    </div>
</template>
