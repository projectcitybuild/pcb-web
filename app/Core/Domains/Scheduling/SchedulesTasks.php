<?php

namespace App\Core\Domains\Scheduling;

use Closure;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Lets the service provider of a domain schedule the tasks of that domain.
 *
 * @mixin ServiceProvider
 */
trait SchedulesTasks
{
    /**
     * @param  Closure(TaskSchedule): void  $addTasks
     */
    protected function scheduleTasks(Closure $addTasks): void
    {
        $this->callAfterResolving(
            Schedule::class,
            fn (Schedule $schedule) => $addTasks(new TaskSchedule($schedule)),
        );
    }
}
