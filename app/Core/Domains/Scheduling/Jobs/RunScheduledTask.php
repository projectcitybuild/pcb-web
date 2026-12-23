<?php

namespace App\Core\Domains\Scheduling\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\BackgroundJobs\ScheduledTaskRegistry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RunScheduledTask implements ShouldQueue
{
    use Queueable;

    public const TIMEOUT_SECONDS = 3600;

    public int $timeout = self::TIMEOUT_SECONDS;
    public bool $failOnTimeout = true;

    public function __construct(
        public string $taskId,
        private string $taskName,
    ) {
        $this->onQueue(JobQueue::LONG_RUNNING->value);
    }

    public function displayName(): string
    {
        return $this->taskName;
    }

    public function handle(ScheduledTaskRegistry $scheduledTasks): void
    {
        $scheduledTasks->run($this->taskId);
    }
}
