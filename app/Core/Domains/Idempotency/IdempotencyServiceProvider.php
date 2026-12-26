<?php

namespace App\Core\Domains\Idempotency;

use App\Core\Domains\Idempotency\Jobs\PruneEventReceiptsJob;
use App\Core\Domains\Scheduling\SchedulesTasks;
use App\Core\Domains\Scheduling\TaskSchedule;
use Illuminate\Support\ServiceProvider;

final class IdempotencyServiceProvider extends ServiceProvider
{
    use SchedulesTasks;

    public function boot(): void
    {
        $this->scheduleTasks(function (TaskSchedule $schedule): void {
            $schedule->job(new PruneEventReceiptsJob, 'Remove old event receipts')
                ->daily();
        });
    }
}
