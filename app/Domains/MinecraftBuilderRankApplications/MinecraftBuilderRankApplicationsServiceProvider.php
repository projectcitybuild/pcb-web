<?php

namespace App\Domains\MinecraftBuilderRankApplications;

use App\Core\Data\NotificationChannel;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\MinecraftBuilderRankApplications\Authorization\BuilderRankDiscussionViewRule;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\ReviewDiscussions\Authorization\ReviewDiscussionAccess;
use App\Domains\ReviewDiscussions\Services\ReviewThreadLinker;
use App\Models\BuilderRankApplication;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MinecraftBuilderRankApplicationsServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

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

    public function boot(): void
    {
        $this->app->make(ReviewDiscussionAccess::class)->registerViewRule(
            subject: BuilderRankApplication::class,
            viewRule: BuilderRankDiscussionViewRule::class,
        );

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('build-rank-apps:remind', 'Remind architects of open applications')
                ->runInBackground()
                ->evenInMaintenanceMode()
                ->hourly();
        });
    }
}
