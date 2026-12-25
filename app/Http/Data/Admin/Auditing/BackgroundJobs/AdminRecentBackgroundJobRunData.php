<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Spatie\LaravelData\Data;

final class AdminRecentBackgroundJobRunData extends Data
{
    public function __construct(
        public string $id,
        public BackgroundJobRunStatus $status,
        public bool $is_stuck,
        public ?int $duration_ms,
        public ?string $queued_at,
        public string $created_at,
    ) {}

    public static function fromModel(BackgroundJobRun $run): self
    {
        return new self(
            id: $run->getKey(),
            status: $run->status,
            is_stuck: $run->isStuck(),
            duration_ms: $run->duration_ms,
            queued_at: $run->queued_at?->toISOString(),
            created_at: $run->created_at->toISOString(),
        );
    }
}
