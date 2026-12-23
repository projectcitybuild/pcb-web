<?php

namespace App\Domains\PlayerMail;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use App\Domains\PlayerMail\Jobs\RecoverPlayerMailBroadcastsJob;
use Illuminate\Support\ServiceProvider;

final class PlayerMailServiceProvider extends ServiceProvider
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
