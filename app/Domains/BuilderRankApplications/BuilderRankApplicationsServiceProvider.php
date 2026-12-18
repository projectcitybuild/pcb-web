<?php

namespace App\Domains\BuilderRankApplications;

use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Domains\BuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Jobs\AssociateDiscordThread;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Models\BuilderRankApplication;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Throwable;

class BuilderRankApplicationsServiceProvider extends ServiceProvider
{
    public function register()
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event) {
            if (
                ! $event->notifiable instanceof BuilderRankApplication ||
                ! $event->notification instanceof BuilderRankAppSubmittedNotification ||
                $event->channel !== NotificationChannel::DISCORD->value
            ) {
                return;
            }

            if (! $event->response instanceof DiscordWebhookResponse) {
                $this->markReviewThreadFailed($event->notifiable);

                return;
            }

            $this->associateReviewThread($event->notifiable, $event->response);
        });
    }

    private function markReviewThreadFailed(BuilderRankApplication $application): void
    {
        $reviewDiscussionService = app(ReviewDiscussionService::class);
        $discussion = $reviewDiscussionService->findOrCreate($application);

        if ($discussion->status === ReviewDiscussionStatus::CREATING) {
            $reviewDiscussionService->markFailed($discussion);
        }
    }

    /**
     * The Discord thread already exists at this point, so a failure here must not lose it: fall back to a retryable job.
     */
    private function associateReviewThread(BuilderRankApplication $application, DiscordWebhookResponse $response): void
    {
        $reviewDiscussionService = app(ReviewDiscussionService::class);
        $discussion = $reviewDiscussionService->findOrCreate($application);
        $guildId = config('services.discord.guild_id');
        $parentChannelId = config('discord.architect_forum_channel_id');

        try {
            $reviewDiscussionService->associateDiscordThread($discussion, $guildId, $parentChannelId, $response);
        } catch (Throwable $exception) {
            Log::error('Could not link Discord review thread; queued for retry', [
                'review_discussion_id' => $discussion->id,
                'thread_id' => $response->channelId,
                'exception' => $exception->getMessage(),
            ]);

            AssociateDiscordThread::dispatch($discussion->id, $guildId, $parentChannelId, $response);
        }
    }
}
