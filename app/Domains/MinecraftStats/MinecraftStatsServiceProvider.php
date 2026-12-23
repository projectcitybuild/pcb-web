<?php

namespace App\Domains\MinecraftStats;

use App\Console\Commands\RecoverServerEventStats;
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
        });
    }
}
