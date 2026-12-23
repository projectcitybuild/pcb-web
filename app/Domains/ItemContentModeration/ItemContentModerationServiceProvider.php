<?php

namespace App\Domains\ItemContentModeration;

use App\Console\Commands\DispatchItemContentAudits;
use App\Console\Commands\MonitorItemContentAudits;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\ItemContentModeration\Jobs\PruneExpiredItemContentData;
use Illuminate\Support\ServiceProvider;

final class ItemContentModerationServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->job(new PruneExpiredItemContentData, 'Prune expired item content')
                ->daily()
                ->withoutOverlapping();

            $schedule->command(DispatchItemContentAudits::class, 'Dispatch pending item content scans')
                ->everyMinute()
                ->withoutOverlapping();

            $schedule->command(MonitorItemContentAudits::class, 'Monitor item content scans')
                ->everyFiveMinutes()
                ->withoutOverlapping();
        });
    }
}
