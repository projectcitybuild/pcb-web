<?php

namespace App\Domains\BackgroundJobs;

use App\Core\Data\JobQueue;
use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use App\Models\BackgroundJobRun;
use App\Models\ScheduledTaskRun;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BackgroundJobDashboard
{
    /**
     * A job left waiting longer than this means workers are not keeping up with its queue.
     */
    public const OLDEST_WAITING_WARNING_MINUTES = 5;

    private const RECENT_FAILURE_LIMIT = 6;

    public function __construct(
        private QueueFactory $queues,
        private ScheduledTaskHistory $scheduledTaskHistory,
    ) {}

    /**
     * @return array{
     *     generatedAt: string,
     *     health: array{
     *         status: 'healthy'|'warning'|'critical',
     *         issues: list<array{severity: 'warning'|'critical', message: string, page: 'runs'|'scheduled-tasks'|null, filters: array<string, string>}>,
     *         waiting: int|null,
     *         running: int|null
     *     },
     *     summary: array{current: array{processed: int, failed: int, failureRate: float|null, p95DurationMs: int|null, p95WaitMs: int|null}, previous: array{processed: int, failed: int, failureRate: float|null, p95DurationMs: int|null, p95WaitMs: int|null}},
     *     buckets: list<array{timestamp: string, succeeded: int, failed: int}>,
     *     queueBuckets: list<array{queue: string, buckets: list<array{succeeded: int, failed: int}>}>,
     *     queues: list<array{queue: string, label: string, processed: int, failed: int, failureRate: float|null, waiting: int|null, delayed: int|null, running: int|null, oldestWaitingAt: string|null}>,
     *     recentFailures: list<array{id: string, job_name: string, exception_class: string|null, queue_label: string, failed_at: string|null}>,
     *     driver: string,
     *     liveSizesAvailable: bool
     * }
     */
    public function forRange(BackgroundJobRange $range): array
    {
        $now = now('UTC');
        $from = $now->copy()->subSeconds($range->seconds());
        $previousFrom = $from->copy()->subSeconds($range->seconds());

        [$buckets, $queueBuckets] = $this->buckets($range, $from, $now);
        $liveSizes = $this->liveQueueSizes();
        $queues = $this->queues($from, $now, $liveSizes);

        return [
            'generatedAt' => $now->toISOString(),
            'health' => $this->health($now, $queues, $liveSizes !== null),
            'summary' => [
                'current' => $this->periodSummary($from, $now),
                'previous' => $this->periodSummary($previousFrom, $from),
            ],
            'buckets' => $buckets,
            'queueBuckets' => $queueBuckets,
            'queues' => $queues,
            'recentFailures' => $this->recentFailures(),
            'driver' => (string) config('queue.connections.'.config('queue.default').'.driver', 'unknown'),
            'liveSizesAvailable' => $liveSizes !== null,
        ];
    }

    /**
     * @return array{
     *     0: list<array{timestamp: string, succeeded: int, failed: int}>,
     *     1: list<array{queue: string, buckets: list<array{succeeded: int, failed: int}>}>
     * }
     */
    private function buckets(BackgroundJobRange $range, Carbon $from, Carbon $now): array
    {
        $bucketSeconds = $range->bucketSeconds();
        $startTimestamp = $from->timestamp;
        $bucketExpression = $this->bucketExpression();
        $bucketBindings = [$startTimestamp, $bucketSeconds, $bucketSeconds, $startTimestamp];
        $bucketCount = intdiv($range->seconds(), $bucketSeconds);

        $queueBucketRows = $this->terminalRunsBetween($from, $now)
            ->selectRaw(
                $bucketExpression.' AS bucket, COALESCE(queue, ?) AS normalized_queue, '
                    .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS succeeded, '
                    .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS failed',
                [
                    ...$bucketBindings,
                    JobQueue::DEFAULT->value,
                    BackgroundJobRunStatus::SUCCEEDED->value,
                    BackgroundJobRunStatus::FAILED->value,
                ],
            )
            ->groupBy('bucket', 'normalized_queue')
            ->orderBy('bucket')
            ->toBase()
            ->get();

        $emptyBucket = ['succeeded' => 0, 'failed' => 0];
        $buckets = [];

        for ($index = 0; $index < $bucketCount; $index++) {
            $buckets[$index] = [
                'timestamp' => $from->copy()->addSeconds($index * $bucketSeconds)->toISOString(),
                ...$emptyBucket,
            ];
        }

        $queueBucketCounts = array_fill_keys(
            array_map(fn (JobQueue $queue): string => $queue->value, JobQueue::cases()),
            array_fill(0, $bucketCount, $emptyBucket),
        );

        foreach ($queueBucketRows as $row) {
            $bucketIndex = intdiv(((int) $row->bucket) - $startTimestamp, $bucketSeconds);

            if (! array_key_exists($bucketIndex, $buckets)) {
                continue;
            }

            $queue = JobQueue::normalize((string) $row->normalized_queue);
            $queueBucketCounts[$queue] ??= array_fill(0, $bucketCount, $emptyBucket);
            $queueBucketCounts[$queue][$bucketIndex]['succeeded'] += (int) $row->succeeded;
            $queueBucketCounts[$queue][$bucketIndex]['failed'] += (int) $row->failed;
            $buckets[$bucketIndex]['succeeded'] += (int) $row->succeeded;
            $buckets[$bucketIndex]['failed'] += (int) $row->failed;
        }

        return [
            array_values($buckets),
            array_map(
                fn (string $queue, array $queueBuckets): array => [
                    'queue' => $queue,
                    'buckets' => $queueBuckets,
                ],
                array_keys($queueBucketCounts),
                array_values($queueBucketCounts),
            ),
        ];
    }

    /**
     * Every known queue, plus any other queue with activity, merged with what the queue backend reports.
     * Queues with neither completed runs in the range nor jobs on the backend are left out.
     *
     * @param  array<string, array{waiting: int, delayed: int, running: int, oldestWaitingAt: string|null}>|null  $liveSizes
     * @return list<array{queue: string, label: string, processed: int, failed: int, failureRate: float|null, waiting: int|null, delayed: int|null, running: int|null, oldestWaitingAt: string|null}>
     */
    private function queues(Carbon $from, Carbon $now, ?array $liveSizes): array
    {
        $totals = [];

        $queueRows = $this->terminalRunsBetween($from, $now)
            ->selectRaw(
                'COALESCE(queue, ?) AS normalized_queue, COUNT(*) AS processed, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS failed',
                [JobQueue::DEFAULT->value, BackgroundJobRunStatus::FAILED->value],
            )
            ->groupBy('normalized_queue')
            ->toBase()
            ->get();

        foreach ($queueRows as $row) {
            $queue = JobQueue::normalize((string) $row->normalized_queue);
            $totals[$queue] ??= ['processed' => 0, 'failed' => 0];
            $totals[$queue]['processed'] += (int) $row->processed;
            $totals[$queue]['failed'] += (int) $row->failed;
        }

        $queueNames = array_values(array_unique([
            ...array_map(fn (JobQueue $queue): string => $queue->value, JobQueue::cases()),
            ...array_keys($totals),
        ]));

        $queues = array_map(function (string $queue) use ($totals, $liveSizes): array {
            $processed = $totals[$queue]['processed'] ?? 0;
            $failed = $totals[$queue]['failed'] ?? 0;
            $live = $liveSizes[$queue] ?? null;

            return [
                'queue' => $queue,
                'label' => JobQueue::labelFor($queue),
                'processed' => $processed,
                'failed' => $failed,
                'failureRate' => $processed === 0 ? null : round(($failed / $processed) * 100, 1),
                'waiting' => $live['waiting'] ?? null,
                'delayed' => $live['delayed'] ?? null,
                'running' => $live['running'] ?? null,
                'oldestWaitingAt' => $live['oldestWaitingAt'] ?? null,
            ];
        }, $queueNames);

        return array_values(array_filter(
            $queues,
            fn (array $queue): bool => $queue['processed'] > 0
                || ($queue['waiting'] ?? 0) > 0
                || ($queue['delayed'] ?? 0) > 0
                || ($queue['running'] ?? 0) > 0,
        ));
    }

    /**
     * Ask the queue backend itself what each known queue holds, rather than relying on tracked lifecycle state.
     * Returns null when the backend cannot be read, so the page can say so instead of showing zeros.
     *
     * @return array<string, array{waiting: int, delayed: int, running: int, oldestWaitingAt: string|null}>|null
     */
    private function liveQueueSizes(): ?array
    {
        $queueNames = array_values(array_unique([
            ...array_map(fn (JobQueue $queue): string => $queue->value, JobQueue::cases()),
            ...BackgroundJobRun::query()
                ->whereNotNull('queue')
                ->whereIn('status', [BackgroundJobRunStatus::QUEUED, BackgroundJobRunStatus::RUNNING])
                ->distinct()
                ->pluck('queue')
                ->map(fn (string $queue): string => JobQueue::normalize($queue))
                ->all(),
        ]));

        try {
            $connection = $this->queues->connection();
            $sizes = [];

            foreach ($queueNames as $queue) {
                $oldestCreatedAt = $connection->creationTimeOfOldestPendingJob($queue);

                $sizes[$queue] = [
                    'waiting' => (int) $connection->pendingSize($queue),
                    'delayed' => (int) $connection->delayedSize($queue),
                    'running' => (int) $connection->reservedSize($queue),
                    'oldestWaitingAt' => is_numeric($oldestCreatedAt)
                        ? Carbon::createFromTimestamp((int) $oldestCreatedAt, 'UTC')->toISOString()
                        : null,
                ];
            }

            return $sizes;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * What needs attention right now, regardless of the selected range.
     *
     * @param  list<array{queue: string, label: string, processed: int, failed: int, failureRate: float|null, waiting: int|null, delayed: int|null, running: int|null, oldestWaitingAt: string|null}>  $queues
     * @return array{
     *     status: 'healthy'|'warning'|'critical',
     *     issues: list<array{severity: 'warning'|'critical', message: string, page: 'runs'|'scheduled-tasks'|null, filters: array<string, string>}>,
     *     waiting: int|null,
     *     running: int|null
     * }
     */
    private function health(Carbon $now, array $queues, bool $liveSizesAvailable): array
    {
        $issues = [];

        $stuck = BackgroundJobRun::query()->stuck()->count();

        if ($stuck > 0) {
            $issues[] = [
                'severity' => 'critical',
                'message' => $stuck.' '.Str::plural('run', $stuck).' stopped making progress',
                'page' => 'runs',
                'filters' => ['status' => 'stuck'],
            ];
        }

        $failedInLastHour = BackgroundJobRun::query()
            ->where('status', BackgroundJobRunStatus::FAILED)
            ->where('failed_at', '>=', $now->copy()->subHour())
            ->count();

        if ($failedInLastHour > 0) {
            $issues[] = [
                'severity' => 'critical',
                'message' => $failedInLastHour.' '.Str::plural('run', $failedInLastHour).' failed in the last hour',
                'page' => 'runs',
                'filters' => ['status' => 'failed'],
            ];
        }

        $retryable = BackgroundJobRun::query()->retryable()->count();

        if ($retryable > 0) {
            $issues[] = [
                'severity' => 'warning',
                'message' => $retryable.' failed '.Str::plural('run', $retryable).' awaiting retry',
                'page' => 'runs',
                'filters' => ['status' => 'retryable'],
            ];
        }

        $waitingWarningCutoff = $now->copy()->subMinutes(self::OLDEST_WAITING_WARNING_MINUTES);

        foreach ($queues as $queue) {
            if ($queue['oldestWaitingAt'] === null) {
                continue;
            }

            $oldestWaitingAt = Carbon::parse($queue['oldestWaitingAt']);

            if ($oldestWaitingAt->lt($waitingWarningCutoff)) {
                $issues[] = [
                    'severity' => 'warning',
                    'message' => 'Jobs on the '.$queue['label'].' queue have waited '
                        .$oldestWaitingAt->diffForHumans($now, ['syntax' => Carbon::DIFF_ABSOLUTE]),
                    'page' => 'runs',
                    'filters' => ['status' => BackgroundJobRunStatus::QUEUED->value, 'queue' => $queue['queue']],
                ];
            }
        }

        $failedScheduledRuns = ScheduledTaskRun::query()
            ->where('status', ScheduledTaskRunStatus::FAILED)
            ->where('finished_at', '>=', $now->copy()->subHour())
            ->count();

        if ($failedScheduledRuns > 0) {
            $issues[] = [
                'severity' => 'critical',
                'message' => $failedScheduledRuns.' scheduled task '.Str::plural('run', $failedScheduledRuns).' failed in the last hour',
                'page' => 'scheduled-tasks',
                'filters' => [],
            ];
        }

        foreach ($this->scheduledTaskHistory->tasks() as $task) {
            if ($task['missed']) {
                $issues[] = [
                    'severity' => 'warning',
                    'message' => 'Scheduled task "'.$task['name'].'" did not run when it was last due',
                    'page' => 'scheduled-tasks',
                    'filters' => [],
                ];
            }
        }

        if (! $liveSizesAvailable) {
            $issues[] = [
                'severity' => 'warning',
                'message' => 'Live queue sizes could not be read from the queue backend',
                'page' => null,
                'filters' => [],
            ];
        }

        $severities = array_column($issues, 'severity');

        return [
            'status' => match (true) {
                in_array('critical', $severities, true) => 'critical',
                $severities !== [] => 'warning',
                default => 'healthy',
            },
            'issues' => $issues,
            'waiting' => $liveSizesAvailable ? array_sum(array_map(fn (array $queue): int => $queue['waiting'] ?? 0, $queues)) : null,
            'running' => $liveSizesAvailable ? array_sum(array_map(fn (array $queue): int => $queue['running'] ?? 0, $queues)) : null,
        ];
    }

    /**
     * @return array{processed: int, failed: int, failureRate: float|null, p95DurationMs: int|null, p95WaitMs: int|null}
     */
    private function periodSummary(Carbon $from, Carbon $to): array
    {
        $counts = $this->terminalRunsBetween($from, $to)
            ->selectRaw('COUNT(*) AS processed, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS failed', [
                BackgroundJobRunStatus::FAILED->value,
            ])
            ->toBase()
            ->first();
        $processed = (int) ($counts->processed ?? 0);
        $failed = (int) ($counts->failed ?? 0);

        return [
            'processed' => $processed,
            'failed' => $failed,
            'failureRate' => $processed === 0 ? null : round(($failed / $processed) * 100, 1),
            'p95DurationMs' => $this->percentile(
                $this->terminalRunsBetween($from, $to)->whereNotNull('duration_ms'),
                'duration_ms',
                0.95,
            ),
            // Only first attempts: a retry's wait includes its backoff, which is not queue latency.
            'p95WaitMs' => $this->percentile(
                $this->terminalRunsBetween($from, $to)
                    ->where('attempts', 1)
                    ->whereNotNull('queued_at')
                    ->whereNotNull('started_at'),
                $this->waitExpression(),
                0.95,
            ),
        ];
    }

    /**
     * Nearest-rank percentile, portable across the supported databases.
     *
     * @param  Builder<BackgroundJobRun>  $query
     */
    private function percentile(Builder $query, string $expression, float $percentile): ?int
    {
        $count = (clone $query)->count();

        if ($count === 0) {
            return null;
        }

        $value = (clone $query)
            ->selectRaw($expression.' AS percentile_value')
            ->orderByRaw($expression)
            ->offset(max(0, (int) ceil($percentile * $count) - 1))
            ->limit(1)
            ->value('percentile_value');

        return $value === null ? null : max(0, (int) round((float) $value));
    }

    /**
     * @return list<array{id: string, job_name: string, exception_class: string|null, queue_label: string, failed_at: string|null}>
     */
    private function recentFailures(): array
    {
        return BackgroundJobRun::query()
            ->where('status', BackgroundJobRunStatus::FAILED)
            ->latest('failed_at')
            ->limit(self::RECENT_FAILURE_LIMIT)
            ->get(['id', 'job_name', 'exception_class', 'queue', 'failed_at'])
            ->map(fn (BackgroundJobRun $run): array => [
                'id' => $run->getKey(),
                'job_name' => $run->job_name,
                'exception_class' => $run->exception_class,
                'queue_label' => JobQueue::labelFor($run->queue),
                'failed_at' => $run->failed_at?->toISOString(),
            ])
            ->all();
    }

    /**
     * Runs that finished, successfully or not, within [from, to).
     *
     * @return Builder<BackgroundJobRun>
     */
    private function terminalRunsBetween(Carbon $from, Carbon $to): Builder
    {
        return BackgroundJobRun::query()
            ->whereIn('status', [BackgroundJobRunStatus::SUCCEEDED, BackgroundJobRunStatus::FAILED])
            ->where('completed_at', '>=', $from)
            ->where('completed_at', '<', $to);
    }

    private function bucketExpression(): string
    {
        $timestampExpression = match ($this->databaseDriver()) {
            'mysql', 'mariadb' => 'UNIX_TIMESTAMP(completed_at)',
            'sqlite' => "CAST(strftime('%s', completed_at) AS INTEGER)",
        };

        return 'FLOOR(('.$timestampExpression.' - ?) / ?) * ? + ?';
    }

    private function waitExpression(): string
    {
        return match ($this->databaseDriver()) {
            'mysql', 'mariadb' => 'TIMESTAMPDIFF(MICROSECOND, queued_at, started_at) / 1000',
            'sqlite' => '(julianday(started_at) - julianday(queued_at)) * 86400000',
        };
    }

    /**
     * @return 'mysql'|'mariadb'|'sqlite'
     */
    private function databaseDriver(): string
    {
        $driver = app('db')->connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException('Background job metrics are not supported by this database driver.');
        }

        return $driver;
    }
}
