<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use App\Core\Data\JobQueue;
use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

final class AdminBackgroundJobRunData extends Data
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $id,
        public string $job_name,
        public BackgroundJobRunStatus $status,
        public bool $is_stuck,
        public ?string $queue,
        public string $queue_label,
        public int $attempts,
        public ?int $max_attempts,
        public ?string $queued_at,
        public ?string $started_at,
        public ?string $completed_at,
        public ?int $duration_ms,
        #[LiteralTypeScriptType('Record<string, JsonValue>')]
        public array $metadata,
        public ?string $exception_class,
        public ?string $error_message,
    ) {}

    public static function fromModel(BackgroundJobRun $run): self
    {
        return new self(
            id: $run->getKey(),
            job_name: $run->job_name,
            status: $run->status,
            is_stuck: $run->isStuck(),
            queue: $run->queue,
            queue_label: JobQueue::labelFor($run->queue),
            attempts: $run->attempts,
            max_attempts: $run->max_attempts,
            queued_at: $run->queued_at?->toISOString(),
            started_at: $run->started_at?->toISOString(),
            completed_at: $run->completed_at?->toISOString(),
            duration_ms: $run->duration_ms,
            metadata: $run->metadata ?? [],
            exception_class: $run->exception_class,
            error_message: $run->error_message,
        );
    }
}
