<?php

namespace App\Domains\HealthCheck;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\HealthCheck\Jobs\MailCanaryJob;
use App\Domains\HealthCheck\Jobs\QueueWorkerHeartbeatJob;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class HealthCheckServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        Event::listen(function (Looping $event): void {
            $this->app->make(QueueWorkerPresence::class)->recordSeen($event->queue);
        });

        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('healthcheck:scheduler', 'Report scheduler health')
                ->runInBackground()
                ->evenInMaintenanceMode()
                ->everyFifteenMinutes();

            $schedule->job(new QueueWorkerHeartbeatJob, 'Check queue worker health')
                ->everyFiveMinutes();

            $schedule->job(new MailCanaryJob, 'Send mail canary')
                ->dailyAt('09:00')
                ->timezone('UTC')
                ->onOneServer();
        });
    }
}
