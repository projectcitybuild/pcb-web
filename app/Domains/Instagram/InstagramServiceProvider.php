<?php

namespace App\Domains\Instagram;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\Instagram\Jobs\RefreshInstagramAccessTokenJob;
use App\Domains\Instagram\Jobs\RefreshInstagramMediaFeedJob;
use Illuminate\Support\ServiceProvider;

final class InstagramServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->job(new RefreshInstagramMediaFeedJob, 'Refresh Instagram media feed', name: 'instagram.media-feed.refresh')
                ->everyThirtyMinutes()
                ->withoutOverlapping(10)
                ->onOneServer();

            $schedule->job(new RefreshInstagramAccessTokenJob, 'Refresh Instagram access token', name: 'instagram.access-token.refresh')
                ->weekly()
                ->timezone('UTC')
                ->withoutOverlapping(10)
                ->onOneServer();
        });
    }
}
