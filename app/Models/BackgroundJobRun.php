<?php

namespace App\Models;

use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use Database\Factories\BackgroundJobRunFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BackgroundJobRun extends Model
{
    /** @use HasFactory<BackgroundJobRunFactory> */
    use HasFactory;
    use Prunable;

    /**
     * A run still marked running after this long has almost certainly lost its worker
     * (killed, OOM, deploy) and will never report completion.
     */
    public const STUCK_RUNNING_AFTER_MINUTES = 15;

    /**
     * A run still waiting this long since it was queued (or last attempted) is not being
     * picked up: either no worker serves its queue or its tracking was lost.
     */
    public const STUCK_QUEUED_AFTER_MINUTES = 30;

    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id',
        'queue_job_id',
        'failed_job_uuid',
        'job_name',
        'job_type',
        'status',
        'queue',
        'metadata',
        'attempts',
        'max_attempts',
        'queued_at',
        'started_at',
        'completed_at',
        'failed_at',
        'duration_ms',
        'exception_class',
        'error_message',
    ];
    protected $casts = [
        'status' => BackgroundJobRunStatus::class,
        'metadata' => 'array',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'duration_ms' => 'integer',
        'queued_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        return self::where('created_at', '<=', now()->subMonths(1));
    }

    /**
     * Runs that are queued or running but have stopped making progress.
     */
    public function scopeStuck(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query
                ->where('status', BackgroundJobRunStatus::RUNNING)
                ->where('started_at', '<', self::stuckRunningCutoff()))
            ->orWhere(fn (Builder $query) => $query
                ->where('status', BackgroundJobRunStatus::QUEUED)
                ->whereRaw('COALESCE(started_at, queued_at) < ?', [self::stuckQueuedCutoff()])));
    }

    /**
     * Runs that are queued or running and still making progress.
     */
    public function scopeActive(Builder $query, BackgroundJobRunStatus $status): void
    {
        match ($status) {
            BackgroundJobRunStatus::RUNNING => $query
                ->where('status', BackgroundJobRunStatus::RUNNING)
                ->where(fn (Builder $query) => $query
                    ->whereNull('started_at')
                    ->orWhere('started_at', '>=', self::stuckRunningCutoff())),
            BackgroundJobRunStatus::QUEUED => $query
                ->where('status', BackgroundJobRunStatus::QUEUED)
                ->whereRaw('(COALESCE(started_at, queued_at) IS NULL OR COALESCE(started_at, queued_at) >= ?)', [self::stuckQueuedCutoff()]),
            default => $query->where('status', $status),
        };
    }

    /**
     * Failed runs whose failed queue record still exists, so they can be retried.
     * Once retried or flushed from the failed jobs table, a failure no longer needs attention.
     */
    public function scopeRetryable(Builder $query): void
    {
        $query->where('status', BackgroundJobRunStatus::FAILED)
            ->whereNotNull('failed_job_uuid')
            ->whereIn('failed_job_uuid', DB::connection(config('queue.failed.database'))
                ->table(config('queue.failed.table', 'failed_jobs'))
                ->select('uuid'));
    }

    public function isStuck(): bool
    {
        return match ($this->status) {
            BackgroundJobRunStatus::RUNNING => $this->started_at !== null
                && $this->started_at->lt(self::stuckRunningCutoff()),
            BackgroundJobRunStatus::QUEUED => ($this->started_at ?? $this->queued_at)?->lt(self::stuckQueuedCutoff()) ?? false,
            default => false,
        };
    }

    private static function stuckRunningCutoff(): Carbon
    {
        return now('UTC')->subMinutes(self::STUCK_RUNNING_AFTER_MINUTES);
    }

    private static function stuckQueuedCutoff(): Carbon
    {
        return now('UTC')->subMinutes(self::STUCK_QUEUED_AFTER_MINUTES);
    }
}
