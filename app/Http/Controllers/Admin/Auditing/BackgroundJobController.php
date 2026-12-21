<?php

namespace App\Http\Controllers\Admin\Auditing;

use App\Core\Data\JobQueue;
use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;
use App\Core\Utilities\LikePattern;
use App\Domains\BackgroundJobs\BackgroundJobDashboard;
use App\Domains\BackgroundJobs\BackgroundJobStatistics;
use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Domains\BackgroundJobs\ScheduledTaskHistory;
use App\Domains\BackgroundJobs\ScheduledTaskRegistry;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BackgroundJobRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class BackgroundJobController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

    /**
     * Run list status filters beyond the stored lifecycle statuses.
     */
    private const STATUS_FILTER_STUCK = 'stuck';

    private const STATUS_FILTER_RETRYABLE = 'retryable';
    private const MAX_BULK_RETRY = 100;
    private const RECENT_RUNS_OF_JOB_LIMIT = 10;

    public function index(Request $request, BackgroundJobDashboard $dashboard): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'range' => ['nullable', 'string', Rule::in(array_map(
                fn (BackgroundJobRange $range): string => $range->value,
                BackgroundJobRange::cases(),
            ))],
            'queue' => ['nullable', 'string', 'max:255'],
        ]);
        $range = BackgroundJobRange::from($validated['range'] ?? BackgroundJobRange::LAST_DAY->value);

        return $this->inertiaRender('BackgroundJobs/Overview', [
            'range' => $range->value,
            'queue' => $validated['queue'] ?? null,
            'dashboard' => fn (): array => $dashboard->forRange($range),
        ]);
    }

    public function scheduledTasks(Request $request, ScheduledTaskHistory $history): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        return $this->inertiaRender('BackgroundJobs/ScheduledTasks', [
            'generatedAt' => now('UTC')->toISOString(),
            'scheduledTasks' => $history->tasks(),
        ]);
    }

    public function jobs(Request $request, BackgroundJobStatistics $statistics): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'range' => ['nullable', 'string', Rule::in(array_map(
                fn (BackgroundJobRange $range): string => $range->value,
                BackgroundJobRange::cases(),
            ))],
        ]);
        $range = BackgroundJobRange::from($validated['range'] ?? BackgroundJobRange::LAST_WEEK->value);

        return $this->inertiaRender('BackgroundJobs/Jobs', [
            'range' => $range->value,
            'jobs' => $statistics->forRange($range),
        ]);
    }

    public function queueTask(Request $request, string $taskId, ScheduledTaskRegistry $scheduledTasks): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $task = $scheduledTasks->find($taskId);
        abort_if($task === null, 404);

        $taskName = (string) ($task->attributes['admin_title'] ?? $task->getSummaryForDisplay());

        RunScheduledTask::dispatch($taskId, $taskName);

        return back()->with('success', 'Scheduled task queued: '.$taskName);
    }

    public function runs(Request $request): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in([
                ...array_map(
                    fn (BackgroundJobRunStatus $status): string => $status->value,
                    BackgroundJobRunStatus::cases(),
                ),
                self::STATUS_FILTER_STUCK,
                self::STATUS_FILTER_RETRYABLE,
            ])],
            'queue' => ['nullable', 'string', 'max:255'],
            'job' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);
        $sortableColumns = [
            'job_name' => 'job_name',
            'queue' => 'queue',
            'status' => 'status',
            'attempts' => 'attempts',
            'duration_ms' => 'duration_ms',
            'queued_at' => 'queued_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);
        $timezone = (string) config('app.timezone');
        $query = BackgroundJobRun::query()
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

        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

        $runs = $query->paginate(50, pageName: 'run_page')->withQueryString();
        $retryableRunIds = BackgroundJobRun::query()
            ->retryable()
            ->whereKey($runs->getCollection()->modelKeys())
            ->pluck('id')
            ->flip();

        return $this->inertiaRender('BackgroundJobs/RunList', [
            'runs' => $runs->through(fn (BackgroundJobRun $run): array => [
                'id' => $run->getKey(),
                'job_name' => $run->job_name,
                'status' => $run->status->value,
                'is_stuck' => $run->isStuck(),
                'can_retry' => $retryableRunIds->has($run->getKey()),
                'queue' => $run->queue,
                'queue_label' => JobQueue::labelFor($run->queue),
                'attempts' => $run->attempts,
                'max_attempts' => $run->max_attempts,
                'duration_ms' => $run->duration_ms,
                'exception_class' => $run->exception_class,
                'queued_at' => $run->queued_at?->toISOString(),
                'completed_at' => $run->completed_at?->toISOString(),
                'created_at' => $run->created_at->toISOString(),
                'show_url' => route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run),
            ]),
            'queueOptions' => $this->queueOptions(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'queue' => $filters['queue'] ?? '',
                'job' => $filters['job'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'indexUrl' => route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS),
            ...$sortState,
        ]);
    }

    /**
     * Requeue every selected run that can still be retried, skipping the rest.
     */
    public function retryMany(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_BULK_RETRY],
            'ids.*' => ['required', 'uuid'],
        ]);
        $requestedIds = array_values(array_unique($validated['ids']));
        $failedJobUuids = BackgroundJobRun::query()
            ->retryable()
            ->whereKey($requestedIds)
            ->pluck('failed_job_uuid')
            ->all();

        if ($failedJobUuids === []) {
            return back()->withErrors([
                'ids' => 'None of the selected runs can be retried any more.',
            ]);
        }

        Artisan::call('queue:retry', ['id' => $failedJobUuids]);

        $retriedCount = count($failedJobUuids);
        $skippedCount = count($requestedIds) - $retriedCount;
        $message = $retriedCount.' failed '.Str::plural('run', $retriedCount).' queued for retry';

        if ($skippedCount > 0) {
            $message .= '; '.$skippedCount.' could no longer be retried';
        }

        return back()->with('success', $message.'.');
    }

    /**
     * Every known queue, plus any other queue a run has used. Cached briefly, since the list
     * only grows when a new queue name appears.
     *
     * @return list<array{value: string, label: string}>
     */
    private function queueOptions(): array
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

    public function show(Request $request, BackgroundJobRun $run): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $canRetry = $run->status === BackgroundJobRunStatus::FAILED
            && $run->failed_job_uuid !== null
            && app('queue.failer')->find($run->failed_job_uuid) !== null;

        return $this->inertiaRender('BackgroundJobs/Show', [
            'can_retry' => $canRetry,
            'back_link' => $this->runBackLink($request),
            'recent_runs' => BackgroundJobRun::query()
                ->where('job_name', $run->job_name)
                ->whereKeyNot($run->getKey())
                ->latest('created_at')
                ->limit(self::RECENT_RUNS_OF_JOB_LIMIT)
                ->get()
                ->map(fn (BackgroundJobRun $recentRun): array => [
                    'id' => $recentRun->getKey(),
                    'status' => $recentRun->status->value,
                    'is_stuck' => $recentRun->isStuck(),
                    'duration_ms' => $recentRun->duration_ms,
                    'queued_at' => $recentRun->queued_at?->toISOString(),
                    'created_at' => $recentRun->created_at->toISOString(),
                ])
                ->all(),
            'run' => [
                'id' => $run->getKey(),
                'job_name' => $run->job_name,
                'status' => $run->status->value,
                'is_stuck' => $run->isStuck(),
                'queue' => $run->queue,
                'queue_label' => JobQueue::labelFor($run->queue),
                'attempts' => $run->attempts,
                'max_attempts' => $run->max_attempts,
                'queued_at' => $run->queued_at?->toISOString(),
                'started_at' => $run->started_at?->toISOString(),
                'completed_at' => $run->completed_at?->toISOString(),
                'duration_ms' => $run->duration_ms,
                'metadata' => $run->metadata ?? [],
                'exception_class' => $run->exception_class,
                'error_message' => $run->error_message,
            ],
        ]);
    }

    public function retry(Request $request, BackgroundJobRun $run): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        abort_unless($run->status === BackgroundJobRunStatus::FAILED, 409);

        $failedJobUuid = $run->failed_job_uuid;
        abort_if($failedJobUuid === null || app('queue.failer')->find($failedJobUuid) === null, 404);

        Artisan::call('queue:retry', ['id' => $failedJobUuid]);

        return back()->with('success', 'Failed job queued for retry: '.$run->job_name);
    }

    /**
     * Send the reader back to the page that led them to this run, keeping its filters,
     * or to the run list when they arrived from anywhere else.
     *
     * @return array{url: string, label: string}
     */
    private function runBackLink(Request $request): array
    {
        $runsLink = [
            'url' => route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS),
            'label' => 'Back to runs',
        ];
        $referer = $request->headers->get('referer');

        if (! is_string($referer) || parse_url($referer, PHP_URL_HOST) !== $request->getHost()) {
            return $runsLink;
        }

        $refererPath = parse_url($referer, PHP_URL_PATH);
        $refererQuery = parse_url($referer, PHP_URL_QUERY);
        $returnableLinks = [
            $runsLink,
            [
                'url' => route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_OVERVIEW),
                'label' => 'Back to overview',
            ],
        ];

        foreach ($returnableLinks as $link) {
            if ($refererPath === parse_url($link['url'], PHP_URL_PATH)) {
                return [
                    'url' => $link['url'].(is_string($refererQuery) && $refererQuery !== '' ? '?'.$refererQuery : ''),
                    'label' => $link['label'],
                ];
            }
        }

        return $runsLink;
    }
}
