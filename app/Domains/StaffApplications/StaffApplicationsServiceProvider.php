<?php

namespace App\Domains\StaffApplications;

use App\Core\Data\NotificationChannel;
use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\ReviewDiscussions\Services\ReviewThreadLinker;
use App\Domains\StaffApplications\Authorization\StaffApplicationDiscussionViewRule;
use App\Domains\StaffApplications\Notifications\StaffAppSubmittedNotification;
use App\Models\StaffApplication;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class StaffApplicationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event) {
            if (
                ! $event->notifiable instanceof StaffApplication ||
                ! $event->notification instanceof StaffAppSubmittedNotification ||
                $event->channel !== NotificationChannel::DISCORD->value
            ) {
                return;
            }

            app(ReviewThreadLinker::class)->recordStarterMessage(
                subject: $event->notifiable,
                response: $event->response,
                parentChannelId: config('discord.staff_application_forum_channel_id'),
            );
        });
    }

    public function boot(): void
    {
        $this->app->make(ReviewDiscussionAccess::class)->registerViewRule(
            subject: StaffApplication::class,
            viewRule: StaffApplicationDiscussionViewRule::class,
        );
    }
}
