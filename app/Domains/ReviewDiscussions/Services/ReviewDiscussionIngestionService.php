<?php

namespace App\Domains\ReviewDiscussions\Services;

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\ExternalAccount;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ReviewDiscussionIngestionService
{
    /**
     * Creates or updates a message from the bot's normalised representation. Repeated or out-of-order deliveries
     * converge on the same row, and deleted messages are never resurrected by late edits.
     *
     * @param  array<string, mixed>  $payload  Validated message payload (see UpsertReviewDiscussionMessageRequest)
     *
     * @throws ConflictHttpException if the Discord message already belongs to a different discussion
     */
    public function upsertMessage(ReviewDiscussion $discussion, string $messageId, array $payload): ReviewDiscussionMessage
    {
        return DB::transaction(function () use ($discussion, $messageId, $payload) {
            $message = ReviewDiscussionMessage::query()
                ->where('external_message_id', $messageId)
                ->lockForUpdate()
                ->first();

            if ($message !== null && $message->review_discussion_id !== $discussion->id) {
                throw new ConflictHttpException('Message belongs to a different review discussion');
            }

            $message ??= new ReviewDiscussionMessage(['external_message_id' => $messageId]);
            $createdAt = CarbonImmutable::parse($payload['created_at']);
            $editedAt = isset($payload['edited_at']) ? CarbonImmutable::parse($payload['edited_at']) : null;
            $author = $payload['author'];

            if (! $message->exists) {
                $message->review_discussion_id = $discussion->id;
                $message->discord_created_at = $createdAt;
            }

            $isStaleEdit = $message->exists
                && $editedAt !== null
                && $message->discord_edited_at !== null
                && $editedAt->lt($message->discord_edited_at);

            if ($message->discord_deleted_at === null && ! $isStaleEdit) {
                $message->fill([
                    'discord_author_id' => $author['discord_user_id'],
                    'author_account_id' => $this->resolveAccountId($author['discord_user_id']),
                    'author_username' => $author['username'],
                    'author_display_name' => $author['display_name'] ?? null,
                    'author_avatar_url' => $author['avatar_url'] ?? null,
                    'author_is_bot' => $author['is_bot'],
                    'content' => $payload['content'] ?? null,
                    'attachments' => $payload['attachments'],
                    'embeds' => $payload['embeds'],
                    'discord_edited_at' => $editedAt,
                ]);
            }

            $message->save();

            $discussion->update([
                'last_message_at' => $discussion->last_message_at === null || $createdAt->gt($discussion->last_message_at)
                    ? $createdAt
                    : $discussion->last_message_at,
                'last_synced_at' => now(),
            ]);

            return $message;
        });
    }

    /**
     * Marks a message as deleted. The row is kept as a tombstone. Returns false if the message is unknown.
     */
    public function markMessageDeleted(ReviewDiscussion $discussion, string $messageId): bool
    {
        return DB::transaction(function () use ($discussion, $messageId) {
            $message = $discussion->messages()
                ->where('external_message_id', $messageId)
                ->lockForUpdate()
                ->first();

            if ($message === null) {
                return false;
            }

            if (! $message->isDeleted()) {
                $message->update(['discord_deleted_at' => now()]);
            }

            $discussion->update(['last_synced_at' => now()]);

            return true;
        });
    }

    /**
     * Discord cannot restore a deleted thread, so a deleted discussion never transitions back.
     *
     * @throws ConflictHttpException when attempting to change the status of a deleted discussion
     */
    public function updateThreadStatus(ReviewDiscussion $discussion, ReviewDiscussionStatus $status): ReviewDiscussion
    {
        if ($discussion->status === ReviewDiscussionStatus::DELETED && $status !== ReviewDiscussionStatus::DELETED) {
            throw new ConflictHttpException('A deleted review discussion cannot be restored');
        }

        $discussion->update([
            'status' => $status,
            'last_synced_at' => now(),
        ]);

        return $discussion;
    }

    /**
     * @throws ModelNotFoundException if no discussion is linked to the thread
     * @throws HttpException (422) if the thread does not belong to the given guild or parent channel
     */
    public function findDiscussionForThread(string $threadId, string $guildId, string $parentChannelId): ReviewDiscussion
    {
        $discussion = ReviewDiscussion::query()
            ->forExternalThread(ReviewDiscussion::PROVIDER_DISCORD, $threadId)
            ->firstOrFail();

        abort_unless(
            $discussion->external_guild_id === $guildId && $discussion->external_channel_id === $parentChannelId,
            422,
            'Thread does not belong to the given guild or channel.',
        );

        return $discussion;
    }

    private function resolveAccountId(string $discordUserId): ?int
    {
        return ExternalAccount::query()
            ->where('provider', ExternalAccount::PROVIDER_DISCORD)
            ->where('provider_user_id', $discordUserId)
            ->value('account_id');
    }
}
