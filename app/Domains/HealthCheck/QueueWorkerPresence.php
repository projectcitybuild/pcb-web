<?php

namespace App\Domains\HealthCheck;

use App\Core\Data\JobQueue;
use Illuminate\Support\Facades\Cache;

/**
 * Remembers which queues have a live worker. Workers report themselves each time they look for a job, so a worker
 * with a long backlog still counts as alive.
 */
final class QueueWorkerPresence
{
    /**
     * How long a worker may stay silent, on top of the longest job it can run
     */
    private const GRACE_SECONDS = 5 * 60;

    /**
     * @param  string  $queues  The queues that the worker serves, separated by commas
     */
    public function recordSeen(string $queues): void
    {
        foreach (explode(',', $queues) as $name) {
            $queue = JobQueue::tryFrom(JobQueue::normalize(trim($name)));

            if ($queue !== null) {
                Cache::put($this->cacheKey($queue), true, $queue->timeoutSeconds() + self::GRACE_SECONDS);
            }
        }
    }

    /**
     * @return list<JobQueue>
     */
    public function queuesWithoutWorker(): array
    {
        return array_values(array_filter(
            JobQueue::cases(),
            fn (JobQueue $queue): bool => ! Cache::has($this->cacheKey($queue)),
        ));
    }

    private function cacheKey(JobQueue $queue): string
    {
        return 'queue-worker:seen:'.$queue->value;
    }
}
