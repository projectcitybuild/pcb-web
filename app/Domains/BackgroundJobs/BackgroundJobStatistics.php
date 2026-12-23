<?php

namespace App\Domains\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * How each job class has behaved: volume, failures and run time.
 */
class BackgroundJobStatistics
{
    /**
     * One row per job class seen in the retained history. Counts and durations cover the range;
     * the last success and failure look across all retained history.
     *
     * @return list<array{
     *     jobName: string,
     *     processed: int,
     *     failed: int,
     *     failureRate: float|null,
     *     medianDurationMs: int|null,
     *     p95DurationMs: int|null,
     *     lastSucceededAt: string|null,
     *     lastFailedAt: string|null
     * }>
     */
    public function forRange(BackgroundJobRange $range): array
    {
        $now = now('UTC');
        $from = $now->copy()->subSeconds($range->seconds());
        $terminalStatuses = [BackgroundJobRunStatus::SUCCEEDED->value, BackgroundJobRunStatus::FAILED->value];

        $lastOutcomes = BackgroundJobRun::query()
            ->whereIn('status', $terminalStatuses)
            ->selectRaw(
                'job_name, MAX(CASE WHEN status = ? THEN completed_at END) AS last_succeeded_at, MAX(CASE WHEN status = ? THEN completed_at END) AS last_failed_at',
                $terminalStatuses,
            )
            ->groupBy('job_name')
            ->toBase()
            ->get()
            ->keyBy('job_name');

        $counts = BackgroundJobRun::query()
            ->whereIn('status', $terminalStatuses)
            ->where('completed_at', '>=', $from)
            ->selectRaw('job_name, COUNT(*) AS processed, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS failed', [
                BackgroundJobRunStatus::FAILED->value,
            ])
            ->groupBy('job_name')
            ->get()
            ->keyBy('job_name');

        $rankedDurations = BackgroundJobRun::query()
            ->whereIn('status', $terminalStatuses)
            ->where('completed_at', '>=', $from)
            ->whereNotNull('duration_ms')
            ->selectRaw('job_name, duration_ms')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY job_name ORDER BY duration_ms) AS duration_rank')
            ->selectRaw('COUNT(*) OVER (PARTITION BY job_name) AS duration_count');
        $percentiles = BackgroundJobRun::query()
            ->fromSub($rankedDurations, 'ranked_durations')
            ->selectRaw(
                'job_name, '
                    .'MAX(CASE WHEN duration_rank = '.$this->nearestRank(50).' THEN duration_ms END) AS median_duration_ms, '
                    .'MAX(CASE WHEN duration_rank = '.$this->nearestRank(95).' THEN duration_ms END) AS p95_duration_ms',
            )
            ->groupBy('job_name')
            ->get()
            ->keyBy('job_name');

        $rows = $lastOutcomes->keys()->map(function (string $jobName) use ($counts, $percentiles, $lastOutcomes): array {
            $processed = (int) ($counts[$jobName]->processed ?? 0);
            $failed = (int) ($counts[$jobName]->failed ?? 0);

            return [
                'jobName' => $jobName,
                'processed' => $processed,
                'failed' => $failed,
                'failureRate' => $processed === 0 ? null : round(($failed / $processed) * 100, 1),
                'medianDurationMs' => $this->integerOrNull($percentiles[$jobName]->median_duration_ms ?? null),
                'p95DurationMs' => $this->integerOrNull($percentiles[$jobName]->p95_duration_ms ?? null),
                'lastSucceededAt' => $this->isoOrNull($lastOutcomes[$jobName]->last_succeeded_at),
                'lastFailedAt' => $this->isoOrNull($lastOutcomes[$jobName]->last_failed_at),
            ];
        });

        return $rows
            ->sortBy([['failed', 'desc'], ['processed', 'desc'], ['jobName', 'asc']])
            ->values()
            ->all();
    }

    /**
     * The 1-based rank holding the given percentile: ceil(percentile / 100 × count), in integer arithmetic.
     */
    private function nearestRank(int $percentile): string
    {
        $rank = '(duration_count * '.$percentile.' + 99) / 100';

        return match (app('db')->connection()->getDriverName()) {
            'mysql', 'mariadb' => 'FLOOR('.$rank.')',
            'sqlite' => 'CAST('.$rank.' AS INTEGER)',
            default => throw new RuntimeException('Background job statistics are not supported by this database driver.'),
        };
    }

    private function integerOrNull(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private function isoOrNull(mixed $timestamp): ?string
    {
        return $timestamp === null ? null : Carbon::parse($timestamp, 'UTC')->toISOString();
    }
}
