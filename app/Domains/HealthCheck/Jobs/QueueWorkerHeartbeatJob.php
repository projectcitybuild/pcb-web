<?php

namespace App\Domains\HealthCheck\Jobs;

use App\Core\Data\JobQueue;
use App\Domains\HealthCheck\Data\QueueHealthCheck;
use App\Domains\HealthCheck\HealthCheckReporter;
use App\Domains\HealthCheck\QueueWorkerPresence;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Pings the queue monitor while every queue has a live worker. If one is missing, the ping is withheld so that the
 * monitor raises the alert.
 */
class QueueWorkerHeartbeatJob implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue(JobQueue::MAINTENANCE->value);
    }

    public function handle(QueueWorkerPresence $workers): void
    {
        $healthCheck = new QueueHealthCheck;

        if (! $healthCheck->enabled()) {
            return;
        }

        $queuesWithoutWorker = $workers->queuesWithoutWorker();

        if ($queuesWithoutWorker !== []) {
            Log::error('Queue health check withheld because some queues have no live worker.', [
                'queues' => array_column($queuesWithoutWorker, 'value'),
            ]);

            return;
        }

        (new HealthCheckReporter($healthCheck))->success();
    }
}
