<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Domains\BackgroundJobs\ScheduledTaskHistory;
use App\Domains\BackgroundJobs\ScheduledTaskRegistry;
use App\Domains\BackgroundJobs\ScheduledTaskRunRecorder;
use App\Domains\HealthCheck\Jobs\QueueWorkerHeartbeatJob;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BackgroundJobRun;
use App\Models\ScheduledTaskRun;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

it('aggregates finished runs into throughput buckets, queue totals and a period summary', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');

    BackgroundJobRun::factory()->create([
        'queue' => JobQueue::INTERACTIVE->value,
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'attempts' => 1,
        'queued_at' => now()->subMinutes(21),
        'started_at' => now()->subMinutes(20),
        'completed_at' => now()->subMinutes(20),
        'duration_ms' => 100,
    ]);
    BackgroundJobRun::factory()->create([
        'queue' => JobQueue::DEFAULT->value,
        'status' => BackgroundJobRunStatus::FAILED,
        'attempts' => 1,
        'queued_at' => now()->subMinutes(27),
        'started_at' => now()->subMinutes(25),
        'completed_at' => now()->subMinutes(25),
        'failed_at' => now()->subMinutes(25),
        'duration_ms' => 300,
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'completed_at' => now()->subHours(30),
        'duration_ms' => 1000,
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'completed_at' => now()->subDays(3),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW, ['range' => '24h']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/Overview')
            ->where('range', '24h')
            ->where('dashboard.summary.current', [
                'processed' => 2,
                'failed' => 1,
                'failureRate' => 50,
                'p95DurationMs' => 300,
                'p95WaitMs' => 120000,
            ])
            ->where('dashboard.summary.previous', [
                'processed' => 1,
                'failed' => 0,
                'failureRate' => 0,
                'p95DurationMs' => 1000,
                'p95WaitMs' => null,
            ])
            ->where('dashboard.buckets.94.succeeded', 1)
            ->where('dashboard.buckets.94.failed', 1)
            ->where('dashboard.queueBuckets.1.queue', JobQueue::INTERACTIVE->value)
            ->where('dashboard.queueBuckets.1.buckets.94.succeeded', 1)
            ->where('dashboard.queueBuckets.2.queue', JobQueue::DEFAULT->value)
            ->where('dashboard.queueBuckets.2.buckets.94.failed', 1)
            ->has('dashboard.queues', 2)
            ->where('dashboard.queues.0.queue', JobQueue::INTERACTIVE->value)
            ->where('dashboard.queues.0.processed', 1)
            ->where('dashboard.queues.0.failureRate', 0)
            ->where('dashboard.queues.0.waiting', 0)
            ->where('dashboard.queues.1.queue', JobQueue::DEFAULT->value)
            ->where('dashboard.queues.1.failed', 1)
            ->where('dashboard.queues.1.failureRate', 100)
            ->where('dashboard.liveSizesAvailable', true)
        );
});

it('returns empty metrics and a healthy status for a range with no activity', function () {
    $account = $this->adminAccount();

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW, ['range' => '1h']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/Overview')
            ->where('dashboard.summary.current', [
                'processed' => 0,
                'failed' => 0,
                'failureRate' => null,
                'p95DurationMs' => null,
                'p95WaitMs' => null,
            ])
            ->has('dashboard.buckets', 60)
            ->has('dashboard.queues', 0)
            ->where('dashboard.health.status', 'healthy')
            ->where('dashboard.health.issues', [])
        );
});

it('groups queue key prefixes under their logical queues', function () {
    $account = $this->adminAccount();

    BackgroundJobRun::factory()->create([
        'queue' => 'queue:default',
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'completed_at' => now()->subMinutes(2),
    ]);
    BackgroundJobRun::factory()->create([
        'queue' => 'queues:bulk',
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'completed_at' => now()->subMinute(),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW, ['range' => '24h']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.queues.0.queue', JobQueue::DEFAULT->value)
            ->where('dashboard.queues.0.label', 'Default')
            ->where('dashboard.queues.0.processed', 1)
            ->where('dashboard.queueBuckets.2.buckets.95.succeeded', 1)
            ->where('dashboard.queues.1.queue', JobQueue::BULK->value)
            ->where('dashboard.queues.1.label', 'Bulk')
            ->where('dashboard.queues.1.processed', 1)
            ->where('dashboard.queueBuckets.3.buckets.95.succeeded', 1)
        );
});

it('keeps the chart queue filter in the overview address', function () {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW, ['queue' => JobQueue::BULK->value]))
        ->assertInertia(fn (Assert $page) => $page->where('queue', JobQueue::BULK->value));
});

it('lists scheduled tasks with their frequency and next run countdown', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:01:00');

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/ScheduledTasks')
            ->where('scheduledTasks', fn (Collection $tasks): bool => $tasks->contains(
                fn (array $task): bool => $task['name'] === 'Check queue worker health'
                    && $task['subtitle'] === QueueWorkerHeartbeatJob::class
                    && $task['expression'] === '*/5 * * * *'
                    && $task['frequency'] === 'Every 5 minutes'
                    && $task['nextRunAt'] === '2026-11-23T12:05:00.000000Z'
                    && $task['secondsUntilNextRun'] === 240
            ))
        );
});

it('queues a scheduled task for execution by a queue worker', function () {
    $account = $this->adminAccount();
    $runs = 0;
    $event = app(Schedule::class)->call(function () use (&$runs): void {
        $runs++;
    })->name('background-jobs-queue-test')->everyMinute();
    $event->withAttributes(['admin_title' => 'Queue test task']);
    $task = collect(app(ScheduledTaskRegistry::class)->all())
        ->firstWhere('name', 'Queue test task');
    Queue::fake([RunScheduledTask::class]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS_QUEUE, $task['id']))
        ->assertRedirect()
        ->assertSessionHas('success', 'Scheduled task queued: Queue test task');

    Queue::assertPushed(
        RunScheduledTask::class,
        fn (RunScheduledTask $job): bool => $job->taskId === $task['id']
            && $job->displayName() === 'Queue test task'
            && $job->queue === JobQueue::LONG_RUNNING->value,
    );
    expect($runs)->toBe(0);

    (new RunScheduledTask($task['id'], 'Queue test task'))->handle(app(ScheduledTaskRegistry::class));

    expect($runs)->toBe(1);
});

it('rejects unknown scheduled task identifiers without queueing work', function () {
    $account = $this->adminAccount();
    Queue::fake([RunScheduledTask::class]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS_QUEUE, str_repeat('0', 64)))
        ->assertNotFound();

    Queue::assertNothingPushed();
});

it('forbids staff from queueing scheduled tasks', function () {
    $account = $this->staffAccount();
    app(Schedule::class)->call(fn () => null)->name('background-jobs-staff-test')->everyMinute();
    $task = collect(app(ScheduledTaskRegistry::class)->all())
        ->firstWhere('name', 'background-jobs-staff-test');
    Queue::fake([RunScheduledTask::class]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS_QUEUE, $task['id']))
        ->assertForbidden();

    Queue::assertNothingPushed();
});

it('reports runs that stopped making progress as a critical health issue', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');

    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(16),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::QUEUED,
        'queued_at' => now()->subMinutes(31),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(14),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::QUEUED,
        'queued_at' => now()->subMinutes(40),
        'started_at' => now()->subMinutes(5),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.health.status', 'critical')
            ->where('dashboard.health.issues', [[
                'severity' => 'critical',
                'message' => '2 runs stopped making progress',
                'page' => 'runs',
                'filters' => ['status' => 'stuck'],
            ]])
        );
});

it('reports failures from the last hour as a critical health issue', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');

    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_at' => now()->subMinutes(30),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_at' => now()->subMinutes(61),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.health.status', 'critical')
            ->where('dashboard.health.issues', [[
                'severity' => 'critical',
                'message' => '1 run failed in the last hour',
                'page' => 'runs',
                'filters' => ['status' => 'failed'],
            ]])
        );
});

it('warns when jobs have waited on a queue longer than the threshold', function () {
    $account = $this->adminAccount();
    config(['queue.default' => 'database']);
    $this->travelTo('2026-11-23 12:00:00');
    Queue::connection('database')->pushRaw(json_encode(['uuid' => (string) Str::uuid()], JSON_THROW_ON_ERROR), JobQueue::BULK->value);
    $this->travelTo('2026-11-23 12:10:00');

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.health.status', 'warning')
            ->where('dashboard.health.issues', [[
                'severity' => 'warning',
                'message' => 'Jobs on the Bulk queue have waited 10 minutes',
                'page' => 'runs',
                'filters' => ['status' => 'queued', 'queue' => JobQueue::BULK->value],
            ]])
            ->where('dashboard.health.waiting', 1)
            ->where('dashboard.queues.0.queue', JobQueue::BULK->value)
            ->where('dashboard.queues.0.waiting', 1)
            ->where('dashboard.queues.0.oldestWaitingAt', '2026-11-23T12:00:00.000000Z')
        );
});

it('reports unreadable queue sizes instead of showing zeros', function () {
    $account = $this->adminAccount();
    $this->mock(QueueFactory::class)
        ->shouldReceive('connection')
        ->andThrow(new RuntimeException('Connection refused'));

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.liveSizesAvailable', false)
            ->where('dashboard.health.status', 'warning')
            ->where('dashboard.health.waiting', null)
            ->where('dashboard.health.issues.0.message', 'Live queue sizes could not be read from the queue backend')
        );
});

it('lists only stuck runs when filtering the run list by stuck', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');

    $stuckRun = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(16),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(14),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['status' => 'stuck']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('runs.data', 1)
            ->where('runs.data.0.id', $stuckRun->id)
            ->where('runs.data.0.is_stuck', true)
        );
});

it('excludes stuck runs when filtering the run list by running', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');

    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(16),
    ]);
    $runningRun = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => now()->subMinutes(14),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['status' => 'running']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('runs.data', 1)
            ->where('runs.data.0.id', $runningRun->id)
            ->where('runs.data.0.is_stuck', false)
        );
});

it('allows long-running jobs their full timeout before treating them as stuck', function (array $run, bool $isStuck) {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');
    $longRunningRun = BackgroundJobRun::factory()->create([
        'queue' => JobQueue::LONG_RUNNING->value,
        ...$run,
    ]);

    $stuckRuns = $isStuck ? 1 : 0;
    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['status' => 'stuck']))
        ->assertInertia(fn (Assert $page) => $page->has('runs.data', $stuckRuns));
    $this->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['status' => $run['status']->value]))
        ->assertInertia(fn (Assert $page) => $page->has('runs.data', 1 - $stuckRuns));
    expect($longRunningRun->refresh()->isStuck())->toBe($isStuck);
})->with([
    'running within the timeout' => [fn () => [
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => Carbon::parse('2026-11-23 10:56:00'),
    ], false],
    'running past the timeout' => [fn () => [
        'status' => BackgroundJobRunStatus::RUNNING,
        'started_at' => Carbon::parse('2026-11-23 10:54:00'),
    ], true],
    'waiting behind a long job' => [fn () => [
        'status' => BackgroundJobRunStatus::QUEUED,
        'queued_at' => Carbon::parse('2026-11-23 10:56:00'),
    ], false],
    'waiting past the timeout' => [fn () => [
        'status' => BackgroundJobRunStatus::QUEUED,
        'queued_at' => Carbon::parse('2026-11-23 10:54:00'),
    ], true],
]);

it('counts only failures still held in the failed jobs table as awaiting retry', function () {
    $account = $this->adminAccount();
    $retryableRun = createFailedRunWithFailedJobRecord();
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => (string) Str::uuid(),
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => null,
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.health.issues', [[
                'severity' => 'warning',
                'message' => '1 failed run awaiting retry',
                'page' => 'runs',
                'filters' => ['status' => 'retryable'],
            ]])
        );

    $this->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['status' => 'retryable']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('runs.data', 1)
            ->where('runs.data.0.id', $retryableRun->id)
        );
});

it('rejects unsupported throughput ranges', function () {
    $account = $this->adminAccount();

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW, ['range' => '365d']))
        ->assertSessionHasErrors('range');
});

it('filters and sorts the background job run list', function () {
    $account = $this->adminAccount();
    $zebra = BackgroundJobRun::factory()->create([
        'job_name' => 'App\\Jobs\\ZebraSync',
        'status' => BackgroundJobRunStatus::FAILED,
        'queue' => 'sync',
    ]);
    $alpha = BackgroundJobRun::factory()->create([
        'job_name' => 'App\\Jobs\\AlphaSync',
        'status' => BackgroundJobRunStatus::FAILED,
        'queue' => 'sync',
    ]);
    BackgroundJobRun::factory()->create([
        'job_name' => 'App\\Jobs\\Unrelated',
        'status' => BackgroundJobRunStatus::QUEUED,
        'queue' => 'sync',
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, [
            'search' => 'Sync',
            'status' => 'failed',
            'queue' => 'sync',
            'sort' => 'job_name',
            'direction' => 'asc',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/RunList')
            ->where('filters.search', 'Sync')
            ->where('filters.status', 'failed')
            ->where('filters.queue', 'sync')
            ->where('sort', 'job_name')
            ->where('direction', 'asc')
            ->has('runs.data', 2)
            ->where('runs.data.0.id', $alpha->id)
            ->where('runs.data.1.id', $zebra->id)
        );
});

it('forbids staff from viewing background job audits', function () {
    $account = $this->staffAccount();

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertForbidden();

    $this->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS))
        ->assertForbidden();

    $this->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS))
        ->assertForbidden();

    $this->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_JOBS))
        ->assertForbidden();
});

it('redirects the former background jobs address to the overview', function () {
    $this->actingAs($this->adminAccount())
        ->get('/audit/background-jobs')
        ->assertRedirect('/audit/background-jobs/overview');
});

it('links a run back to the filtered page that led to it', function (string $refererRoute, array $refererQuery, string $label) {
    $run = BackgroundJobRun::factory()->create();
    $refererUrl = route($refererRoute, $refererQuery);

    $this->actingAs($this->adminAccount())
        ->withHeader('referer', $refererUrl)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page
            ->where('back_link.url', $refererUrl)
            ->where('back_link.label', $label)
        );
})->with([
    'filtered run list' => [RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS->value, ['status' => 'failed', 'run_page' => 2], 'Back to runs'],
    'overview' => [RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW->value, ['range' => '7d'], 'Back to overview'],
]);

it('links a run back to the run list when it was reached from elsewhere', function (string $refererUrl) {
    $run = BackgroundJobRun::factory()->create();

    $this->actingAs($this->adminAccount())
        ->withHeader('referer', $refererUrl)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page
            ->where('back_link.url', route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS))
            ->where('back_link.label', 'Back to runs')
        );
})->with([
    'another admin page' => fn () => route(RoutesWebAdmin::AUDITING_INDEX),
    'another site with the same path' => fn () => 'https://example.com'.parse_url(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW), PHP_URL_PATH),
]);

it('renders safe details for an authorized job run', function () {
    $account = $this->adminAccount();
    $run = BackgroundJobRun::factory()->create([
        'metadata' => [
            'discord_user_id' => '123456789012345678',
            'sync_id' => 'sync-123',
        ],
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/Show')
            ->where('run.id', $run->id)
            ->where('run.queue_label', 'Default')
            ->where('run.metadata.discord_user_id', '123456789012345678')
            ->missing('run.payload')
        );
});

it('requeues an available failed job and resets its tracked run', function () {
    $account = $this->adminAccount();
    config(['queue.default' => 'database']);

    $failedJobUuid = (string) Str::uuid();
    $run = BackgroundJobRun::factory()->create([
        'job_name' => BackgroundJobRetryTestJob::class,
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => $failedJobUuid,
    ]);
    $payload = json_encode([
        'uuid' => $failedJobUuid,
        'displayName' => BackgroundJobRetryTestJob::class,
        'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
        'data' => [
            'commandName' => BackgroundJobRetryTestJob::class,
            'command' => serialize(new BackgroundJobRetryTestJob),
        ],
        'background_job_run_id' => $run->id,
        'attempts' => 3,
    ], JSON_THROW_ON_ERROR);
    app('queue.failer')->log('database', 'default', $payload, new RuntimeException('Job failure'));

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page->where('can_retry', true));

    $this->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY, $run))
        ->assertRedirect()
        ->assertSessionHas('success', 'Failed job queued for retry: '.BackgroundJobRetryTestJob::class);

    $this->assertDatabaseCount('jobs', 1);
    $this->assertDatabaseCount('failed_jobs', 0);
    $this->assertDatabaseHas('background_job_runs', [
        'id' => $run->id,
        'status' => BackgroundJobRunStatus::QUEUED->value,
        'attempts' => 0,
    ]);
});

it('does not expose requeue for failed runs without an available failed queue record', function () {
    $account = $this->adminAccount();
    $run = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => (string) Str::uuid(),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page->where('can_retry', false));

    $this->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY, $run))
        ->assertNotFound();

    $this->assertDatabaseCount('jobs', 0);
});

it('rejects requeueing runs that are no longer failed', function () {
    $account = $this->adminAccount();
    $failedJobUuid = (string) Str::uuid();
    $run = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'failed_job_uuid' => $failedJobUuid,
    ]);
    app('queue.failer')->log(
        'database',
        'default',
        json_encode(['uuid' => $failedJobUuid, 'background_job_run_id' => $run->id], JSON_THROW_ON_ERROR),
        new RuntimeException('Job failure'),
    );

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY, $run))
        ->assertConflict();

    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 1);
});

it('forbids staff from requeueing failed jobs', function () {
    $account = $this->staffAccount();
    $run = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => (string) Str::uuid(),
    ]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY, $run))
        ->assertForbidden();

    $this->assertDatabaseCount('jobs', 0);
});

it('filters the run list to a single job by its exact class name', function () {
    $account = $this->adminAccount();
    $matchingRun = BackgroundJobRun::factory()->create(['job_name' => 'App\\Jobs\\SyncDiscordRole']);
    BackgroundJobRun::factory()->create(['job_name' => 'App\\Jobs\\SyncDiscordRoleBatch']);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['job' => 'App\\Jobs\\SyncDiscordRole']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.job', 'App\\Jobs\\SyncDiscordRole')
            ->has('runs.data', 1)
            ->where('runs.data.0.id', $matchingRun->id)
        );
});

it('filters the run list by the day runs were dispatched', function (array $range, array $expectedRunNames) {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');
    BackgroundJobRun::factory()->create(['job_name' => 'Monday', 'created_at' => '2026-11-23 00:00:00']);
    BackgroundJobRun::factory()->create(['job_name' => 'Sunday', 'created_at' => '2026-11-22 23:59:59']);
    BackgroundJobRun::factory()->create(['job_name' => 'Saturday', 'created_at' => '2026-11-21 08:00:00']);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, [...$range, 'sort' => 'job_name', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('runs.data', fn (Collection $runs): bool => $runs->pluck('job_name')->all() === $expectedRunNames)
        );
})->with([
    'from a day' => [['from' => '2026-11-22'], ['Monday', 'Sunday']],
    'up to a day' => [['to' => '2026-11-22'], ['Saturday', 'Sunday']],
    'a single day' => [['from' => '2026-11-22', 'to' => '2026-11-22'], ['Sunday']],
]);

it('rejects a dispatch range that ends before it starts', function () {
    $this->actingAs($this->adminAccount())
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['from' => '2026-11-22', 'to' => '2026-11-21']))
        ->assertSessionHasErrors('to');
});

it('finds runs by their exception class and marks which ones can be retried', function () {
    $account = $this->adminAccount();
    $retryableRun = createFailedRunWithFailedJobRecord();
    $retryableRun->update(['exception_class' => 'GuzzleHttp\\Exception\\ConnectException']);
    $flushedRun = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => (string) Str::uuid(),
        'exception_class' => 'GuzzleHttp\\Exception\\ConnectException',
    ]);
    BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'exception_class' => 'RuntimeException',
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS, ['search' => 'ConnectException']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('runs.data', 2)
            ->where('runs.data', fn (Collection $runs): bool => $runs->pluck('can_retry', 'id')->sortKeys()->all() === collect([
                $retryableRun->id => true,
                $flushedRun->id => false,
            ])->sortKeys()->all())
            ->where('runs.data.0.exception_class', 'GuzzleHttp\\Exception\\ConnectException')
        );
});

it('requeues the selected failed runs that can still be retried and skips the rest', function () {
    $account = $this->adminAccount();
    $firstRun = createFailedRunWithFailedJobRecord();
    $secondRun = createFailedRunWithFailedJobRecord();
    $flushedRun = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => (string) Str::uuid(),
    ]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY_MANY), [
            'ids' => [$firstRun->id, $secondRun->id, $flushedRun->id],
        ])
        ->assertRedirect()
        ->assertSessionHas('success', '2 failed runs queued for retry; 1 could no longer be retried.');

    $this->assertDatabaseCount('failed_jobs', 0);
    $this->assertDatabaseHas('background_job_runs', ['id' => $firstRun->id, 'status' => BackgroundJobRunStatus::QUEUED->value]);
    $this->assertDatabaseHas('background_job_runs', ['id' => $secondRun->id, 'status' => BackgroundJobRunStatus::QUEUED->value]);
    $this->assertDatabaseHas('background_job_runs', ['id' => $flushedRun->id, 'status' => BackgroundJobRunStatus::FAILED->value]);
});

it('reports an error when none of the selected runs can be retried', function () {
    $account = $this->adminAccount();
    $succeededRun = BackgroundJobRun::factory()->create(['status' => BackgroundJobRunStatus::SUCCEEDED]);

    $this->actingAs($account)
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY_MANY), ['ids' => [$succeededRun->id]])
        ->assertSessionHasErrors(['ids' => 'None of the selected runs can be retried any more.']);
});

it('rejects a bulk retry without valid run identifiers', function (array $payload) {
    $this->actingAs($this->adminAccount())
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY_MANY), $payload)
        ->assertSessionHasErrors();
})->with([
    'no identifiers' => [['ids' => []]],
    'not identifiers' => [['ids' => ['not-a-uuid']]],
]);

it('forbids staff from retrying runs in bulk', function () {
    $run = createFailedRunWithFailedJobRecord();

    $this->actingAs($this->staffAccount())
        ->post(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RETRY_MANY), ['ids' => [$run->id]])
        ->assertForbidden();

    $this->assertDatabaseCount('failed_jobs', 1);
});

it('lists other recent runs of the same job on a run', function () {
    $account = $this->adminAccount();
    $run = BackgroundJobRun::factory()->create(['job_name' => 'App\\Jobs\\SendMail']);
    $siblingRun = BackgroundJobRun::factory()->create(['job_name' => 'App\\Jobs\\SendMail']);
    BackgroundJobRun::factory()->create(['job_name' => 'App\\Jobs\\SendDiscordMessage']);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent_runs', 1)
            ->where('recent_runs.0.id', $siblingRun->id)
        );
});

it('summarises each job class with its failures, run times and latest outcomes', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:00:00');
    $mailer = 'App\\Jobs\\SendMail';
    $syncer = 'App\\Jobs\\SyncRoles';

    foreach ([100, 200, 300, 400] as $index => $durationMs) {
        BackgroundJobRun::factory()->create([
            'job_name' => $mailer,
            'status' => BackgroundJobRunStatus::SUCCEEDED,
            'completed_at' => now()->subHours($index + 1),
            'duration_ms' => $durationMs,
        ]);
    }
    BackgroundJobRun::factory()->create([
        'job_name' => $mailer,
        'status' => BackgroundJobRunStatus::FAILED,
        'completed_at' => now()->subMinutes(10),
        'failed_at' => now()->subMinutes(10),
        'duration_ms' => 5000,
    ]);
    BackgroundJobRun::factory()->create([
        'job_name' => $syncer,
        'status' => BackgroundJobRunStatus::SUCCEEDED,
        'completed_at' => now()->subDays(10),
        'duration_ms' => 50,
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_JOBS, ['range' => '7d']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/Jobs')
            ->where('range', '7d')
            ->where('jobs', [
                [
                    'jobName' => $mailer,
                    'processed' => 5,
                    'failed' => 1,
                    'failureRate' => 20,
                    'medianDurationMs' => 300,
                    'p95DurationMs' => 5000,
                    'lastSucceededAt' => now()->subHour()->toISOString(),
                    'lastFailedAt' => now()->subMinutes(10)->toISOString(),
                ],
                [
                    'jobName' => $syncer,
                    'processed' => 0,
                    'failed' => 0,
                    'failureRate' => null,
                    'medianDurationMs' => null,
                    'p95DurationMs' => null,
                    'lastSucceededAt' => now()->subDays(10)->toISOString(),
                    'lastFailedAt' => null,
                ],
            ])
        );
});

it('reports whether a scheduled task missed its last due time', function (?string $lastStartedAt, ?string $lastSkippedAt, bool $missed) {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:12:00');
    $task = registerTestScheduledTask('background-jobs-missed-test');
    ScheduledTaskRun::factory()->forTask(str_repeat('a', 64))->create(['started_at' => '2026-11-23 11:00:00']);

    if ($lastStartedAt !== null) {
        ScheduledTaskRun::factory()->forTask($task['id'])->create(['started_at' => $lastStartedAt]);
    }

    if ($lastSkippedAt !== null) {
        Cache::put(ScheduledTaskRunRecorder::lastSkippedCacheKey($task['id']), Carbon::parse($lastSkippedAt)->toISOString());
    }

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS))
        ->assertInertia(fn (Assert $page) => $page
            ->component('BackgroundJobs/ScheduledTasks')
            ->where('scheduledTasks', fn (Collection $tasks): bool => $tasks->firstWhere('id', $task['id'])['missed'] === $missed
                && $tasks->firstWhere('id', $task['id'])['lastDueAt'] === '2026-11-23T12:05:00.000000Z')
        );
})->with([
    'ran when due' => ['2026-11-23 12:05:02', null, false],
    'skipped when due' => ['2026-11-23 12:00:01', '2026-11-23 12:05:01', false],
    'last ran before it was due' => ['2026-11-23 12:00:01', null, true],
    'never ran' => [null, null, true],
]);

it('does not report tasks as missed before scheduled task history covers their due time', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:12:00');
    $task = registerTestScheduledTask('background-jobs-history-start-test');
    ScheduledTaskRun::factory()->forTask(str_repeat('a', 64))->create(['started_at' => '2026-11-23 12:06:00']);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS))
        ->assertInertia(fn (Assert $page) => $page
            ->where('scheduledTasks', fn (Collection $tasks): bool => $tasks->firstWhere('id', $task['id'])['missed'] === false)
        );
});

it('lists the most recent runs of each scheduled task, oldest first', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:12:00');
    $task = registerTestScheduledTask('background-jobs-recent-runs-test');

    foreach (range(12, 1) as $minutesAgo) {
        ScheduledTaskRun::factory()->forTask($task['id'])->create(['started_at' => now()->subMinutes($minutesAgo)]);
    }
    ScheduledTaskRun::factory()->forTask($task['id'])->failed()->create(['started_at' => now()]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SCHEDULED_TASKS))
        ->assertInertia(fn (Assert $page) => $page
            ->where('scheduledTasks', function (Collection $tasks) use ($task): bool {
                $recentRuns = collect($tasks->firstWhere('id', $task['id'])['recentRuns']);

                return $recentRuns->count() === ScheduledTaskHistory::RECENT_RUN_LIMIT
                    && $recentRuns->first()['startedAt'] === now()->subMinutes(9)->toISOString()
                    && $recentRuns->last()['status'] === 'failed';
            })
        );
});

it('raises missed and failing scheduled tasks as overview health issues', function () {
    $account = $this->adminAccount();
    $this->travelTo('2026-11-23 12:12:00');
    $task = registerTestScheduledTask('background-jobs-health-test');
    ScheduledTaskRun::factory()->forTask(str_repeat('a', 64))->failed()->create([
        'started_at' => now()->subMinutes(30),
        'finished_at' => now()->subMinutes(29),
    ]);

    $this->actingAs($account)
        ->get(route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.health.status', 'critical')
            ->where('dashboard.health.issues', fn (Collection $issues): bool => $issues->contains([
                'severity' => 'critical',
                'message' => '1 scheduled task run failed in the last hour',
                'page' => 'scheduled-tasks',
                'filters' => [],
            ]) && $issues->contains([
                'severity' => 'warning',
                'message' => 'Scheduled task "'.$task['name'].'" did not run when it was last due',
                'page' => 'scheduled-tasks',
                'filters' => [],
            ]))
        );
});

/**
 * @return array{id: string, name: string}
 */
function registerTestScheduledTask(string $name): array
{
    app(Schedule::class)->call(fn () => null)->name($name)->everyFiveMinutes();

    return collect(app(ScheduledTaskRegistry::class)->all())->firstWhere('name', $name);
}

function createFailedRunWithFailedJobRecord(): BackgroundJobRun
{
    $failedJobUuid = (string) Str::uuid();
    $run = BackgroundJobRun::factory()->create([
        'status' => BackgroundJobRunStatus::FAILED,
        'failed_job_uuid' => $failedJobUuid,
    ]);
    app('queue.failer')->log(
        'database',
        'default',
        json_encode(['uuid' => $failedJobUuid, 'background_job_run_id' => $run->id], JSON_THROW_ON_ERROR),
        new RuntimeException('Job failure'),
    );

    return $run;
}

final class BackgroundJobRetryTestJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void {}
}
