<?php

namespace App\Domains\AccountDeletion;

use App\Console\Commands\ProcessAccountDeletions;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class AccountDeletionServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->command(ProcessAccountDeletions::class, 'Scrub deleted accounts')
                ->hourly()
                ->withoutOverlapping();
        });
    }
}
