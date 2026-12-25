<script setup lang="ts">
import ReviewDiscussion from '../../../../resources/js/admin/Components/Discussion/ReviewDiscussion.vue'

type Discussion = App.Http.Data.Admin.Review.AdminReviewDiscussionData
type Message = Discussion['messages'][number]

const props = defineProps<{ state: 'messages' | 'failed' | 'missing' }>()

const message: Message = {
    id: 1,
    discord_user_id: '1',
    author_username: 'notch',
    author_display_name: 'Notch',
    author_avatar_url: null,
    author_is_bot: false,
    content: null,
    attachments: null,
    discord_created_at: '2026-01-14T12:00:00Z',
    discord_edited_at: null,
    discord_deleted_at: null,
    discord_url: null,
}
const markdown = [
    'I **approve** this, see <@123> and ||the secret|| or [the map](https://example.com/map).',
    '> A quote with `code`',
    '- First\n- Second',
    '```\n/lp user Notch parent set architect\n```',
].join('\n')

const discussions: Record<typeof props.state, Discussion | null> = {
    messages: {
        id: 1,
        status: 'archived',
        thread_url: 'https://discord.com/channels/1/2',
        next_cursor: 'older',
        messages: [
            { ...message, id: 1, author_username: 'pcb', author_display_name: null, author_is_bot: true, content: 'New application' },
            { ...message, id: 2, content: markdown, discord_edited_at: '2026-01-14T13:00:00Z', discord_url: 'https://discord.com/channels/1/2/3' },
            { ...message, id: 3, content: 'Never mind', discord_deleted_at: '2026-01-14T14:00:00Z' },
            {
                ...message,
                id: 4,
                attachments: [{ id: '1', filename: 'town-hall.png', url: 'https://example.com/town-hall.png', content_type: 'image/png', size: 1 }],
            },
        ],
    },
    failed: { id: 1, status: 'failed', thread_url: null, next_cursor: null, messages: [] },
    missing: null,
}
</script>

<template>
    <ReviewDiscussion :discussion="discussions[props.state]" messages-url="/visual-test-messages" />
</template>
