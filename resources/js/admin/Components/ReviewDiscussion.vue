<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import Badge from './Badge.vue'
import Card from './Card.vue'
import { DiscordMarkdown } from './DiscordMarkdown'
import OutlinedButton from './OutlinedButton.vue'
import { format } from '../Utilities/DateFormatter'

type Discussion = App.Http.Data.AdminReviewDiscussionData
type Message = App.Http.Data.AdminReviewDiscussionMessageData

const props = defineProps<{
    discussion: Discussion | null,
    messagesUrl: string,
}>()

const messages = ref<Message[]>([])
const nextCursor = ref<string | null>(null)
const isLoadingOlder = ref(false)
const loadError = ref<string | null>(null)

watch(
    () => props.discussion,
    (discussion) => {
        messages.value = discussion?.messages ?? []
        nextCursor.value = discussion?.next_cursor ?? null
    },
    { immediate: true },
)

const status = computed(() => {
    switch (props.discussion?.status) {
        case 'active':
            return { variant: 'success' as const, label: 'Active' }
        case 'archived':
            return { variant: 'default' as const, label: 'Archived' }
        case 'deleted':
            return { variant: 'danger' as const, label: 'Thread deleted' }
        case 'failed':
            return { variant: 'danger' as const, label: 'Unavailable' }
        case 'creating':
        default:
            return { variant: 'warning' as const, label: 'Creating' }
    }
})

const emptyNotice = computed(() => {
    switch (props.discussion?.status) {
        case 'creating':
            return 'The Discord thread is being created.'
        case 'failed':
            return 'This discussion is unavailable because its Discord thread could not be created.'
        default:
            return 'No messages yet.'
    }
})

const notice = computed(() => {
    switch (props.discussion?.status) {
        case 'archived':
            return 'This thread is archived on Discord. Stored messages are still shown below.'
        case 'deleted':
            return 'The original Discord thread was deleted. Stored messages are still shown below.'
        default:
            return null
    }
})

const initials = (message: Message): string => (message.author_display_name ?? message.author_username).slice(0, 2).toUpperCase()

async function loadOlderMessages(): Promise<void> {
    if (nextCursor.value === null || isLoadingOlder.value) {
        return
    }

    isLoadingOlder.value = true
    loadError.value = null

    try {
        const url = `${props.messagesUrl}?cursor=${encodeURIComponent(nextCursor.value)}`
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        })

        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`)
        }

        const page = (await response.json()) as Discussion
        messages.value = [...page.messages, ...messages.value]
        nextCursor.value = page.next_cursor
    } catch {
        loadError.value = 'Could not load older messages. Please try again.'
    } finally {
        isLoadingOlder.value = false
    }
}
</script>

<template>
    <Card padding="none" class="overflow-hidden rounded-xl border border-border bg-surface">
        <div class="flex items-center justify-between gap-2 border-b border-border p-4">
            <h2 class="text-base font-semibold">Discussion</h2>
            <div class="flex items-center gap-3">
                <Badge v-if="discussion" :variant="status.variant">{{ status.label }}</Badge>
                <a
                    v-if="discussion?.thread_url"
                    :href="discussion.thread_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-sm font-medium text-primary-active underline-offset-2 hover:underline"
                >
                    Open in Discord
                </a>
            </div>
        </div>

        <div v-if="discussion === null" class="p-4 text-sm text-muted">
            No discussion has been created for this application yet.
        </div>

        <template v-else>
            <p v-if="notice" class="border-b border-border bg-surface-muted px-4 py-3 text-sm text-muted">
                {{ notice }}
            </p>

            <div class="p-4">
                <OutlinedButton
                    v-if="nextCursor !== null"
                    variant="secondary"
                    class="mb-4 w-full"
                    :disabled="isLoadingOlder"
                    @click="loadOlderMessages"
                >
                    {{ isLoadingOlder ? 'Loading…' : 'Load older messages' }}
                </OutlinedButton>

                <p v-if="loadError" class="mb-4 text-sm text-red-500">{{ loadError }}</p>

                <p v-if="messages.length === 0" class="text-sm text-muted">{{ emptyNotice }}</p>

                <ol v-else class="divide-y divide-border">
                    <li v-for="message in messages" :key="message.id" class="flex gap-3 py-4">
                        <img
                            v-if="message.author_avatar_url"
                            :src="message.author_avatar_url"
                            alt=""
                            loading="lazy"
                            referrerpolicy="no-referrer"
                            class="size-8 shrink-0 rounded-full"
                        />
                        <div
                            v-else
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-surface-muted text-xs font-semibold text-muted"
                        >
                            {{ initials(message) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-2">
                                <span class="text-sm font-semibold">{{ message.author_display_name ?? message.author_username }}</span>
                                <Badge v-if="message.author_is_bot" size="sm">Bot</Badge>
                                <time :datetime="message.discord_created_at" class="text-xs text-muted">
                                    {{ format(message.discord_created_at) }}
                                </time>
                                <span v-if="message.discord_edited_at" class="text-xs text-muted">(edited)</span>
                                <a
                                    v-if="message.discord_url"
                                    :href="message.discord_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs font-medium text-primary-active underline-offset-2 hover:underline"
                                >
                                    View on Discord
                                </a>
                            </div>

                            <p v-if="message.discord_deleted_at" class="mt-1 text-xs italic text-muted">
                                Deleted on Discord {{ format(message.discord_deleted_at) }}
                            </p>

                            <div
                                v-if="message.content"
                                class="mt-1 break-words whitespace-pre-wrap text-sm leading-6"
                                :class="message.discord_deleted_at ? 'text-muted line-through' : 'text-foreground'"
                            >
                                <DiscordMarkdown :content="message.content" />
                            </div>

                            <ul v-if="message.attachments?.length" class="mt-2 space-y-1">
                                <li v-for="(attachment, index) in message.attachments" :key="index">
                                    <a
                                        :href="attachment.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="break-all text-sm text-primary-active underline-offset-2 hover:underline"
                                    >
                                        {{ attachment.filename }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>
                </ol>
            </div>
        </template>
    </Card>
</template>
