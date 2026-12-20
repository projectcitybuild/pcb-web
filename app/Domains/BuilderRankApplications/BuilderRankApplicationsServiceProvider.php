<?php

namespace App\Domains\BuilderRankApplications;

use App\Core\Data\NotificationChannel;
use App\Domains\BuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\ReviewDiscussions\Services\ReviewThreadLinker;
use App\Models\BuilderRankApplication;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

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

            app(ReviewThreadLinker::class)->recordStarterMessage(
                subject: $event->notifiable,
                response: $event->response,
                parentChannelId: config('discord.architect_forum_channel_id'),
            );
        });
    }
}
