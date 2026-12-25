<?php

namespace App\Http\Controllers\Admin\Auditing;

use App\Core\Domains\Scheduling\Jobs\RunScheduledTask;
use App\Domains\BackgroundJobs\BackgroundJobDashboard;
use App\Domains\BackgroundJobs\BackgroundJobStatistics;
use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Domains\BackgroundJobs\Queries\BackgroundJobRunListQuery;
use App\Domains\BackgroundJobs\ScheduledTaskHistory;
use App\Domains\BackgroundJobs\ScheduledTaskRegistry;
use App\Domains\BackgroundJobs\UseCases\RetryBackgroundJobRuns;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobDashboardData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobOverviewPageData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobRunData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobRunListData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobRunListPageData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobRunPageData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminBackgroundJobStatisticsPageData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminRecentBackgroundJobRunData;
use App\Http\Data\Admin\Auditing\BackgroundJobs\AdminScheduledTaskListPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BackgroundJobRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class BackgroundJobController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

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

        return $this->inertiaRender('BackgroundJobs/Overview', new AdminBackgroundJobOverviewPageData(
            range: $range,
            queue: $validated['queue'] ?? null,
            dashboard: AdminBackgroundJobDashboardData::from($dashboard->forRange($range)),
        ));
    }

    public function scheduledTasks(Request $request, ScheduledTaskHistory $history): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        return $this->inertiaRender('BackgroundJobs/ScheduledTasks', new AdminScheduledTaskListPageData(
            generatedAt: now('UTC')->toISOString(),
            scheduledTasks: $history->tasks(),
        ));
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

        return $this->inertiaRender('BackgroundJobs/Jobs', new AdminBackgroundJobStatisticsPageData(
            range: $range,
            jobs: $statistics->forRange($range),
        ));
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

    public function runs(Request $request, BackgroundJobRunListQuery $runListQuery): Response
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
                BackgroundJobRunListQuery::STATUS_FILTER_STUCK,
                BackgroundJobRunListQuery::STATUS_FILTER_RETRYABLE,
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
        $query = $runListQuery->filtered($filters);

        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

        $runs = $query->paginate(50, pageName: 'run_page')->withQueryString();
        $retryableRunIds = BackgroundJobRun::query()
            ->retryable()
            ->whereKey($runs->getCollection()->modelKeys())
            ->pluck('id')
            ->flip();

        return $this->inertiaRender('BackgroundJobs/RunList', new AdminBackgroundJobRunListPageData(
            ...$sortState,
            runs: $runs->through(fn (BackgroundJobRun $run): array => AdminBackgroundJobRunListData::fromModel(
                $run,
                canRetry: $retryableRunIds->has($run->getKey()),
            )->toArray())->toArray(),
            queueOptions: $runListQuery->queueOptions(),
            filters: [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'queue' => $filters['queue'] ?? '',
                'job' => $filters['job'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            indexUrl: route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_RUNS),
        ));
    }

    /**
     * Requeue every selected run that can still be retried, skipping the rest.
     */
    public function retryMany(Request $request, RetryBackgroundJobRuns $retryRuns): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_BULK_RETRY],
            'ids.*' => ['required', 'uuid'],
        ]);
        $requestedIds = array_values(array_unique($validated['ids']));
        $retriedCount = $retryRuns->retryMany($requestedIds);

        if ($retriedCount === 0) {
            return back()->withErrors([
                'ids' => 'None of the selected runs can be retried any more.',
            ]);
        }

        $skippedCount = count($requestedIds) - $retriedCount;
        $message = $retriedCount.' failed '.Str::plural('run', $retriedCount).' queued for retry';

        if ($skippedCount > 0) {
            $message .= '; '.$skippedCount.' could no longer be retried';
        }

        return back()->with('success', $message.'.');
    }

    public function show(Request $request, BackgroundJobRun $run, RetryBackgroundJobRuns $retryRuns): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        return $this->inertiaRender('BackgroundJobs/Show', new AdminBackgroundJobRunPageData(
            can_retry: $retryRuns->canRetry($run),
            back_link: $this->runBackLink($request),
            recent_runs: BackgroundJobRun::query()
                ->where('job_name', $run->job_name)
                ->whereKeyNot($run->getKey())
                ->latest('created_at')
                ->limit(self::RECENT_RUNS_OF_JOB_LIMIT)
                ->get()
                ->map(fn (BackgroundJobRun $recentRun): AdminRecentBackgroundJobRunData => AdminRecentBackgroundJobRunData::fromModel($recentRun))
                ->all(),
            run: AdminBackgroundJobRunData::fromModel($run),
        ));
    }

    public function retry(Request $request, BackgroundJobRun $run, RetryBackgroundJobRuns $retryRuns): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        abort_unless($run->status === BackgroundJobRunStatus::FAILED, 409);

        abort_unless($retryRuns->canRetry($run), 404);

        $retryRuns->retry($run);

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
