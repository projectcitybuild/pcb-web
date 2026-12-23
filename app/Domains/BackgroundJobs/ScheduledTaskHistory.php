<?php

namespace App\Domains\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use App\Models\ScheduledTaskRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * What each scheduled task has actually done, beside when it was due.
 */
class ScheduledTaskHistory
{
    public const RECENT_RUN_LIMIT = 10;

    public function __construct(private ScheduledTaskRegistry $registry) {}

    /**
     * Every scheduled task with its recent runs, and whether it missed its last due time.
     *
     * A task counts as missed only once history covers its due time, so turning tracking on, or a
     * fresh environment that has never run the scheduler, does not report every task as missed.
     *
     * @return list<array{
     *     id: string,
     *     name: string,
     *     subtitle: string,
     *     expression: string,
     *     frequency: string,
     *     timezone: string,
     *     nextRunAt: string,
     *     secondsUntilNextRun: int,
     *     lastDueAt: string,
     *     expectedToRun: bool,
     *     recentRuns: list<array{id: string, status: ScheduledTaskRunStatus, startedAt: string, finishedAt: string|null, durationMs: int|null, exitCode: int|null, exceptionClass: string|null}>,
     *     lastSkippedAt: string|null,
     *     missed: bool
     * }>
     */
    public function tasks(): array
    {
        $tasks = $this->registry->all();
        $recentRuns = $this->recentRunsByTask(array_column($tasks, 'id'));
        $historyStartedAt = ScheduledTaskRun::query()->min('started_at');
        $historyStartedAt = $historyStartedAt === null ? null : Carbon::parse($historyStartedAt, 'UTC');

        return array_map(function (array $task) use ($recentRuns, $historyStartedAt): array {
            $runs = $recentRuns[$task['id']] ?? [];
            $lastSkippedAt = Cache::get(ScheduledTaskRunRecorder::lastSkippedCacheKey($task['id']));
            $lastDueAt = Carbon::parse($task['lastDueAt']);
            $lastActivityAt = collect([
                $runs === [] ? null : $runs[array_key_last($runs)]['startedAt'],
                $lastSkippedAt,
            ])->filter()->map(fn (string $timestamp): Carbon => Carbon::parse($timestamp))->max();

            return [
                ...$task,
                'recentRuns' => $runs,
                'lastSkippedAt' => is_string($lastSkippedAt) ? $lastSkippedAt : null,
                'missed' => $task['expectedToRun']
                    && $historyStartedAt !== null
                    && $historyStartedAt->lte($lastDueAt)
                    && ($lastActivityAt === null || $lastActivityAt->lt($lastDueAt)),
            ];
        }, $tasks);
    }

    /**
     * The latest runs of each task, oldest first, in one query.
     *
     * @param  list<string>  $taskIds
     * @return array<string, list<array{id: string, status: ScheduledTaskRunStatus, startedAt: string, finishedAt: string|null, durationMs: int|null, exitCode: int|null, exceptionClass: string|null}>>
     */
    private function recentRunsByTask(array $taskIds): array
    {
        if ($taskIds === []) {
            return [];
        }

        $rankedRuns = ScheduledTaskRun::query()
            ->select('*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY task_id ORDER BY started_at DESC) AS recent_rank')
            ->whereIn('task_id', $taskIds);

        return ScheduledTaskRun::query()
            ->fromSub($rankedRuns, 'scheduled_task_runs')
            ->where('recent_rank', '<=', self::RECENT_RUN_LIMIT)
            ->orderBy('started_at')
            ->get()
            ->groupBy('task_id')
            ->map(fn ($runs): array => $runs->map(fn (ScheduledTaskRun $run): array => [
                'id' => $run->getKey(),
                'status' => $run->status,
                'startedAt' => $run->started_at->toISOString(),
                'finishedAt' => $run->finished_at?->toISOString(),
                'durationMs' => $run->duration_ms,
                'exitCode' => $run->exit_code,
                'exceptionClass' => $run->exception_class,
            ])->values()->all())
            ->all();
    }
}
