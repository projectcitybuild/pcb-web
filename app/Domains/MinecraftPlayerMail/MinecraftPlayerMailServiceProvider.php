<?php

namespace App\Domains\MinecraftPlayerMail;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\MinecraftPlayerMail\Jobs\RecoverPlayerMailBroadcastsJob;
use Illuminate\Support\ServiceProvider;

final class MinecraftPlayerMailServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->job(new RecoverPlayerMailBroadcastsJob, 'Recover player mail broadcasts', name: 'player-mail.broadcast-recovery')
                ->everyMinute()
                ->withoutOverlapping(10);
        });
    }
}
