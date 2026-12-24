<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import Card from '../../../../Components/ManageCard.vue'
import PageHeader from '../../../../Components/PageHeader.vue'
import LinkButton from '../../../../Components/LinkButton.vue'

const props = defineProps<AdminSharedPageProps & AdminInertiaPageProps['manage/Accounts/AccountDeletionArchive']>()

function label(key: string): string {
    return key.replaceAll('_', ' ').replace(/^./, (first) => first.toUpperCase())
}
</script>

<template>
    <div class="space-y-6">
        <Head :title="'Deletion Archive: Account #' + props.account_id" />

        <PageHeader :title="`Deletion Archive: Account #${props.account_id}`">
            <template #actions>
                <LinkButton :href="`/manage/accounts/${props.account_id}?tab=deletion`" variant="outline">Back to account</LinkButton>
            </template>
        </PageHeader>

        <p class="text-sm text-muted">This is restricted information. Each view of this page is recorded.</p>

        <Card>
            <dl class="space-y-4 text-sm">
                <div v-for="(value, key) in props.archive" :key="key">
                    <dt class="text-xs text-muted">{{ label(String(key)) }}</dt>
                    <dd class="mt-1 text-foreground">
                        <pre v-if="value !== null && typeof value === 'object'" class="whitespace-pre-wrap break-words">{{ JSON.stringify(value, null, 2) }}</pre>
                        <span v-else>{{ value ?? '—' }}</span>
                    </dd>
                </div>
            </dl>
        </Card>
    </div>
</template>
