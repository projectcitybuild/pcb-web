<?php

namespace App\Domains\MinecraftBans;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class MinecraftBansServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('bans:expire', 'Expire player bans')
                ->everyFifteenMinutes();
        });
    }
}
