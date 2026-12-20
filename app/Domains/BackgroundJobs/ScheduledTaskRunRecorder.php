<?php

namespace App\Domains\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use App\Models\ScheduledTaskRun;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Records each scheduled task run from the scheduler's own events. A failure to record is logged
 * and swallowed: history is diagnostic and must never stop a task from running.
 */
class ScheduledTaskRunRecorder
{
    /**
     * Runs started in this process, keyed by the event's object id, so the events that follow
     * update the same record.
     *
     * @var array<int, string>
     */
    private array $runIdsByEvent = [];

    public function __construct(private ScheduledTaskRegistry $registry) {}

    public function starting(Event $event): void
    {
        $this->record('starting', function () use ($event): void {
            $run = ScheduledTaskRun::query()->create([
                'task_id' => $this->registry->idFor($event),
                'task_name' => $this->taskName($event),
                'status' => ScheduledTaskRunStatus::RUNNING,
                'ran_in_background' => (bool) $event->runInBackground,
                'started_at' => now('UTC'),
            ]);

            $this->runIdsByEvent[spl_object_id($event)] = $run->getKey();
        });
    }

    /**
     * The scheduler reports a background task as finished once it has launched; its real outcome
     * arrives later through {@see backgroundFinished()}.
     */
    public function finished(Event $event): void
    {
        if ($event->runInBackground) {
            return;
        }

        $this->record('finishing', fn () => $this->complete($this->runStartedHere($event), $event->exitCode));
    }

    public function failed(Event $event, Throwable $exception): void
    {
        $this->record('failure', function () use ($event, $exception): void {
            $run = $this->runStartedHere($event);

            if ($run === null) {
                return;
            }

            $this->complete($run, $event->exitCode, failed: true);
            $run->update(['exception_class' => $exception::class]);
        });
    }

    /**
     * Called from the separate process that a background task reports its exit code from.
     */
    public function backgroundFinished(Event $event): void
    {
        $this->record('background finishing', function () use ($event): void {
            $run = ScheduledTaskRun::query()
                ->where('task_id', $this->registry->idFor($event))
                ->where('status', ScheduledTaskRunStatus::RUNNING)
                ->latest('started_at')
                ->first();

            $this->complete($run, $event->exitCode);
        });
    }

    /**
     * Remember that a task was due but deliberately not run (a condition, overlap or another server),
     * so it is not reported as missed.
     */
    public function skipped(Event $event): void
    {
        $this->record('skip', fn () => Cache::put(
            self::lastSkippedCacheKey($this->registry->idFor($event)),
            now('UTC')->toISOString(),
            now()->addDays(2),
        ));
    }

    public static function lastSkippedCacheKey(string $taskId): string
    {
        return 'scheduled-task:last-skipped:'.$taskId;
    }

    private function complete(?ScheduledTaskRun $run, ?int $exitCode, bool $failed = false): void
    {
        if ($run === null) {
            return;
        }

        $finishedAt = now('UTC');
        $failed = $failed || ($exitCode !== null && $exitCode !== 0);

        $run->update([
            'status' => $failed ? ScheduledTaskRunStatus::FAILED : ScheduledTaskRunStatus::SUCCEEDED,
            'exit_code' => $exitCode,
            'finished_at' => $finishedAt,
            'duration_ms' => max(0, (int) $run->started_at->diffInMilliseconds($finishedAt)),
        ]);
    }

    private function runStartedHere(Event $event): ?ScheduledTaskRun
    {
        $runId = $this->runIdsByEvent[spl_object_id($event)] ?? null;

        return $runId === null ? null : ScheduledTaskRun::query()->find($runId);
    }

    private function taskName(Event $event): string
    {
        return (string) ($event->attributes['admin_title'] ?? $event->description ?? $event->getSummaryForDisplay());
    }

    private function record(string $phase, callable $record): void
    {
        try {
            $record();
        } catch (Throwable $exception) {
            Log::warning('Scheduled task history could not be recorded.', [
                'phase' => $phase,
                'exception_class' => $exception::class,
            ]);
        }
    }
}
