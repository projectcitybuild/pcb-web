<?php

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use App\Domains\BackgroundJobs\ScheduledTaskRegistry;
use App\Domains\BackgroundJobs\ScheduledTaskRunRecorder;
use App\Models\ScheduledTaskRun;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

it('records a successful run of a scheduled task', function () {
    $this->travelTo('2026-11-23 12:00:00');
    $task = registerRecordedScheduledTask('recorder-success-test', fn () => null);

    app(ScheduledTaskRegistry::class)->run($task['id']);

    $run = ScheduledTaskRun::query()->sole();
    expect($run->task_id)->toBe($task['id'])
        ->and($run->task_name)->toBe('recorder-success-test')
        ->and($run->status)->toBe(ScheduledTaskRunStatus::SUCCEEDED)
        ->and($run->exit_code)->toBe(0)
        ->and($run->started_at->toISOString())->toBe('2026-11-23T12:00:00.000000Z')
        ->and($run->duration_ms)->toBe(0);
});

it('records the exception of a scheduled task that throws', function () {
    $task = registerRecordedScheduledTask('recorder-exception-test', function (): void {
        throw new DomainException('Broken');
    });

    expect(fn () => app(ScheduledTaskRegistry::class)->run($task['id']))->toThrow(DomainException::class);

    $run = ScheduledTaskRun::query()->sole();
    expect($run->status)->toBe(ScheduledTaskRunStatus::FAILED)
        ->and($run->exit_code)->toBe(1)
        ->and($run->exception_class)->toBe(DomainException::class)
        ->and($run->finished_at)->not->toBeNull();
});

it('records a scheduled task that exits unsuccessfully as failed', function () {
    $task = registerRecordedScheduledTask('recorder-exit-code-test', fn () => false);

    expect(fn () => app(ScheduledTaskRegistry::class)->run($task['id']))->toThrow(RuntimeException::class);

    expect(ScheduledTaskRun::query()->sole())
        ->status->toBe(ScheduledTaskRunStatus::FAILED)
        ->exit_code->toBe(1);
});

it('records a background task from the moment it finishes, not when it launches', function () {
    $this->travelTo('2026-11-23 12:00:00');
    $task = registerRecordedScheduledTask('recorder-background-test', fn () => null);
    $event = app(ScheduledTaskRegistry::class)->find($task['id']);
    $event->runInBackground = true;
    $event->exitCode = null;

    event(new ScheduledTaskStarting($event));
    event(new ScheduledTaskFinished($event, 0.01));

    expect(ScheduledTaskRun::query()->sole())
        ->status->toBe(ScheduledTaskRunStatus::RUNNING)
        ->ran_in_background->toBeTrue();

    $this->travel(3)->seconds();
    $event->exitCode = 0;
    event(new ScheduledBackgroundTaskFinished($event));

    expect(ScheduledTaskRun::query()->sole())
        ->status->toBe(ScheduledTaskRunStatus::SUCCEEDED)
        ->duration_ms->toBe(3000);
});

it('remembers when a due task was skipped without recording a run', function () {
    $this->travelTo('2026-11-23 12:00:00');
    $task = registerRecordedScheduledTask('recorder-skip-test', fn () => null);

    event(new ScheduledTaskSkipped(app(ScheduledTaskRegistry::class)->find($task['id'])));

    expect(Cache::get(ScheduledTaskRunRecorder::lastSkippedCacheKey($task['id'])))->toBe('2026-11-23T12:00:00.000000Z');
    $this->assertDatabaseCount('scheduled_task_runs', 0);
});

it('still runs a scheduled task when its history cannot be recorded', function () {
    $runs = 0;
    $task = registerRecordedScheduledTask('recorder-storage-failure-test', function () use (&$runs): void {
        $runs++;
    });
    Schema::drop('scheduled_task_runs');

    app(ScheduledTaskRegistry::class)->run($task['id']);

    expect($runs)->toBe(1);
});

/**
 * @return array{id: string, name: string}
 */
function registerRecordedScheduledTask(string $name, Closure $callback): array
{
    app(Schedule::class)->call($callback)->name($name)->everyFiveMinutes();

    return collect(app(ScheduledTaskRegistry::class)->all())->firstWhere('name', $name);
}
