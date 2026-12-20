<?php

namespace App\Domains\ReviewDiscussions\Services;

use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Jobs\AssociateDiscordThread;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Records the outcome of posting a subject's starter message into a Discord forum channel, which creates the
 * thread its review discussion is mirrored from.
 */
final class ReviewThreadLinker
{
    public function __construct(
        private readonly ReviewDiscussionService $reviewDiscussionService,
    ) {}

    /**
     * Links the subject's discussion to the created thread, or marks it failed if Discord returned no message.
     *
     * The Discord thread already exists once a response arrives, so a failure while linking must not lose it:
     * linking falls back to a retryable job.
     */
    public function recordStarterMessage(Model $subject, mixed $response, ?string $parentChannelId): void
    {
        if (! $response instanceof DiscordWebhookResponse) {
            $this->markFailedIfNotLinked($subject);

            return;
        }

        $discussion = $this->reviewDiscussionService->findOrCreate($subject);
        $guildId = config('services.discord.guild_id');

        try {
            $this->reviewDiscussionService->associateDiscordThread($discussion, $guildId, $parentChannelId, $response);
        } catch (Throwable $exception) {
            Log::error('Could not link Discord review thread; queued for retry', [
                'review_discussion_id' => $discussion->id,
                'thread_id' => $response->channelId,
                'exception' => $exception->getMessage(),
            ]);

            AssociateDiscordThread::dispatch($discussion->id, $guildId, $parentChannelId, $response);
        }
    }

    /**
     * Only a discussion that never received its Discord thread is marked failed, so a failure in another
     * notification channel cannot mark an already-linked discussion as failed.
     */
    public function markFailedIfNotLinked(Model $subject): void
    {
        $discussion = $this->reviewDiscussionService->findOrCreate($subject);

        if ($discussion->status === ReviewDiscussionStatus::CREATING) {
            $this->reviewDiscussionService->markFailed($discussion);
        }
    }
}
