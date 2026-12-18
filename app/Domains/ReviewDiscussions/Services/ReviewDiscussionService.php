<?php

namespace App\Domains\ReviewDiscussions\Services;

use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ReviewDiscussionService
{
    /**
     * Returns the discussion for a subject and purpose, creating it in the `creating` state if absent.
     *
     * Uses createOrFirst so concurrent callers converge on a single row via the unique index.
     */
    public function findOrCreate(Model $discussable, string $purpose = ReviewDiscussion::PURPOSE_REVIEW): ReviewDiscussion
    {
        return ReviewDiscussion::createOrFirst(
            [
                'discussable_type' => $discussable->getMorphClass(),
                'discussable_id' => $discussable->getKey(),
                'purpose' => $purpose,
            ],
            [
                'provider' => ReviewDiscussion::PROVIDER_DISCORD,
                'status' => ReviewDiscussionStatus::CREATING,
            ],
        );
    }

    /**
     * Links a discussion to the Discord thread created by its starter message. Idempotent for the same thread.
     */
    public function associateDiscordThread(
        ReviewDiscussion $discussion,
        ?string $guildId,
        ?string $parentChannelId,
        DiscordWebhookResponse $response,
    ): ReviewDiscussion {
        $discussion->update([
            'provider' => ReviewDiscussion::PROVIDER_DISCORD,
            'external_guild_id' => $guildId,
            'external_channel_id' => $parentChannelId,
            'external_thread_id' => $response->channelId,
            'external_starter_message_id' => $response->messageId,
            'status' => ReviewDiscussionStatus::ACTIVE,
        ]);
        return $discussion;
    }

    /**
     * Links an existing Discord thread to a subject, creating the discussion if needed.
     *
     * @throws ConflictHttpException if the subject is linked to another thread, or the thread belongs to another discussion
     */
    public function associateExistingThread(
        Model $subject,
        string $purpose,
        string $guildId,
        string $parentChannelId,
        string $threadId,
        string $starterMessageId,
    ): ReviewDiscussion {
        return DB::transaction(function () use ($subject, $purpose, $guildId, $parentChannelId, $threadId, $starterMessageId) {
            $discussion = $this->findOrCreate($subject, $purpose);

            if ($discussion->external_thread_id !== null && $discussion->external_thread_id !== $threadId) {
                throw new ConflictHttpException('This review discussion is already linked to a different Discord thread');
            }

            $threadOwner = ReviewDiscussion::query()->forExternalThread(ReviewDiscussion::PROVIDER_DISCORD, $threadId)->first();

            if ($threadOwner !== null && $threadOwner->isNot($discussion)) {
                throw new ConflictHttpException('This Discord thread is already linked to a different review discussion');
            }

            return $this->associateDiscordThread(
                $discussion,
                $guildId,
                $parentChannelId,
                new DiscordWebhookResponse(messageId: $starterMessageId, channelId: $threadId),
            );
        });
    }

    public function markFailed(ReviewDiscussion $discussion): void
    {
        $discussion->update(['status' => ReviewDiscussionStatus::FAILED]);
    }

    /**
     * The newest messages first, for cursor pagination. Callers reverse them to display chronologically.
     */
    public function latestMessages(ReviewDiscussion $discussion, int $perPage = 50): CursorPaginator
    {
        return ReviewDiscussionMessage::query()
            ->where('review_discussion_id', $discussion->id)
            ->orderByDesc('discord_created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage);
    }
}
