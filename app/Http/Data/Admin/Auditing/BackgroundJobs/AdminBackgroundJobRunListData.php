<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use App\Core\Data\JobQueue;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BackgroundJobRun;
use Spatie\LaravelData\Data;

final class AdminBackgroundJobRunListData extends Data
{
    /**
     * @param  bool  $is_stuck  Queued or running, but no longer making progress
     * @param  bool  $can_retry  Failed, and its failed queue record still exists
     */
    public function __construct(
        public string $id,
        public string $job_name,
        public BackgroundJobRunStatus $status,
        public bool $is_stuck,
        public bool $can_retry,
        public ?string $queue,
        public string $queue_label,
        public int $attempts,
        public ?int $max_attempts,
        public ?int $duration_ms,
        public ?string $exception_class,
        public ?string $queued_at,
        public ?string $completed_at,
        public string $created_at,
        public string $show_url,
    ) {}

    public static function fromModel(BackgroundJobRun $run, bool $canRetry): self
    {
        return new self(
            id: $run->getKey(),
            job_name: $run->job_name,
            status: $run->status,
            is_stuck: $run->isStuck(),
            can_retry: $canRetry,
            queue: $run->queue,
            queue_label: JobQueue::labelFor($run->queue),
            attempts: $run->attempts,
            max_attempts: $run->max_attempts,
            duration_ms: $run->duration_ms,
            exception_class: $run->exception_class,
            queued_at: $run->queued_at?->toISOString(),
            completed_at: $run->completed_at?->toISOString(),
            created_at: $run->created_at->toISOString(),
            show_url: route(RoutesWebAdmin::AUDITING_BACKGROUND_JOBS_SHOW, $run),
        );
    }
}
