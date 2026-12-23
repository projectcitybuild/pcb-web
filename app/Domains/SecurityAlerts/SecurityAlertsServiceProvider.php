<?php

namespace App\Domains\SecurityAlerts;

use App\Console\Commands\RecoverServerEventSecurityAlerts;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class SecurityAlertsServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(RecoverServerEventSecurityAlerts::class, 'Recover unprocessed security alerts')
                ->everyMinute()
                ->withoutOverlapping();
        });
    }
}
