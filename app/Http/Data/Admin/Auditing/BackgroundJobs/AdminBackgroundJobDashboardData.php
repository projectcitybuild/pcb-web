<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use Spatie\LaravelData\Data;

final class AdminBackgroundJobDashboardData extends Data
{
    /**
     * @param  array{current: array{processed: int, failed: int, failureRate: float|null, p95DurationMs: int|null, p95WaitMs: int|null}, previous: array{processed: int, failed: int, failureRate: float|null, p95DurationMs: int|null, p95WaitMs: int|null}}  $summary
     * @param  list<array{timestamp: string, succeeded: int, failed: int}>  $buckets
     * @param  list<array{queue: string, buckets: list<array{succeeded: int, failed: int}>}>  $queueBuckets
     * @param  list<array{queue: string, label: string, processed: int, failed: int, failureRate: float|null, waiting: int|null, delayed: int|null, running: int|null, oldestWaitingAt: string|null}>  $queues  The sizes are live, and null when they could not be read
     * @param  list<array{id: string, job_name: string, exception_class: string|null, queue_label: string, failed_at: string|null}>  $recentFailures
     */
    public function __construct(
        public string $generatedAt,
        public AdminBackgroundJobHealthData $health,
        public array $summary,
        public array $buckets,
        public array $queueBuckets,
        public array $queues,
        public array $recentFailures,
        public string $driver,
        public bool $liveSizesAvailable,
    ) {}
}
