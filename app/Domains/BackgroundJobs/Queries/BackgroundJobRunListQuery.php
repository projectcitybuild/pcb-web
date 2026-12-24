<?php

namespace App\Domains\BackgroundJobs\Queries;

use App\Core\Data\JobQueue;
use App\Core\Utilities\LikePattern;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

final class BackgroundJobRunListQuery
{
    /**
     * Status filters beyond the stored lifecycle statuses.
     */
    public const STATUS_FILTER_STUCK = 'stuck';

    public const STATUS_FILTER_RETRYABLE = 'retryable';

    /**
     * Unsorted, so the caller can apply its own order and pagination.
     *
     * @param  array{search?: string|null, status?: string|null, queue?: string|null, job?: string|null, from?: string|null, to?: string|null}  $filters
     * @return Builder<BackgroundJobRun>
     */
    public function filtered(array $filters): Builder
    {
        $timezone = (string) config('app.timezone');

        return BackgroundJobRun::query()
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($query) => $query
                    ->where('job_name', 'like', LikePattern::contains($search))
                    ->orWhere('queue', 'like', LikePattern::contains($search))
                    ->orWhere('exception_class', 'like', LikePattern::contains($search))
            ))
            ->when($filters['status'] ?? null, fn ($query, string $status) => match ($status) {
                self::STATUS_FILTER_STUCK => $query->stuck(),
                self::STATUS_FILTER_RETRYABLE => $query->retryable(),
                default => $query->active(BackgroundJobRunStatus::from($status)),
            })
            ->when($filters['queue'] ?? null, fn ($query, string $queue) => $query->where('queue', $queue))
            ->when($filters['job'] ?? null, fn ($query, string $job) => $query->where('job_name', $job))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where(
                'created_at',
                '>=',
                Carbon::createFromFormat('Y-m-d', $from, $timezone)->startOfDay()->utc(),
            ))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where(
                'created_at',
                '<',
                Carbon::createFromFormat('Y-m-d', $to, $timezone)->addDay()->startOfDay()->utc(),
            ));
    }

    /**
     * Every known queue, plus any other queue a run has used. Cached briefly, since the list
     * only grows when a new queue name appears.
     *
     * @return list<array{value: string, label: string}>
     */
    public function queueOptions(): array
    {
        return Cache::remember('background-jobs:queue-options', now()->addMinutes(5), fn (): array => collect(JobQueue::cases())
            ->map(fn (JobQueue $queue): array => [
                'value' => $queue->value,
                'label' => $queue->label(),
            ])
            ->concat(BackgroundJobRun::query()
                ->whereNotNull('queue')
                ->distinct()
                ->orderBy('queue')
                ->pluck('queue')
                ->map(fn (string $queue): array => [
                    'value' => $queue,
                    'label' => JobQueue::labelFor($queue),
                ]))
            ->unique('value')
            ->values()
            ->all());
    }
}
