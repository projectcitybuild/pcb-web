<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use Spatie\LaravelData\Data;

final class AdminScheduledTaskListPageData extends Data
{
    /**
     * @param  list<array{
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
     * }>  $scheduledTasks
     */
    public function __construct(
        public string $generatedAt,
        public array $scheduledTasks,
    ) {}
}
