<?php

namespace App\Domains\Milestones;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class MilestonesServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('milestones:record', 'Record milestones that accounts have reached')
                ->withoutOverlapping()
                ->hourly();
        });
    }
}
