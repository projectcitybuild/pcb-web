<?php

namespace App\Domains\Backup;

use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class BackupServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command('backup:clean', 'Clean old backups')
                ->withoutOverlapping()
                ->daily();

            $schedule->command('backup:run', 'Create application backup')
                ->withoutOverlapping()
                ->daily();

            $schedule->command('backup:monitor', 'Monitor backup health')
                ->withoutOverlapping()
                ->daily();
        });
    }
}
