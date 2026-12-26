<?php

namespace App\Domains\MinecraftStats;

use App\Console\Commands\RecoverServerEventStats;
use App\Console\Commands\SnapshotMinecraftPlayerStats;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class MinecraftStatsServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(RecoverServerEventStats::class, 'Recover unprocessed player stats')
                ->everyMinute()
                ->withoutOverlapping();

            // The later runs only do something if the earlier ones failed, or were skipped during maintenance.
            $schedule->command(SnapshotMinecraftPlayerStats::class, 'Snapshot player stats')
                ->cron('0,10,20,30,40,50 0 * * *')
                ->timezone('UTC');
        });
    }
}
