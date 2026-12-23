<?php

namespace App\Models;

use App\Core\Data\JobQueue;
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

    /**
     * How long after a long job's timeout its run counts as stuck.
     */
    private const LONG_RUNNING_GRACE_MINUTES = 5;

    /**
     * SQL for the cutoff that applies to the queue of each run.
     *
     * @see cutoffBindings()
     */
    private const CUTOFF_FOR_QUEUE = 'CASE WHEN queue = ? THEN ? ELSE ? END';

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
                ->whereRaw('started_at < '.self::CUTOFF_FOR_QUEUE, self::cutoffBindings(self::STUCK_RUNNING_AFTER_MINUTES)))
            ->orWhere(fn (Builder $query) => $query
                ->where('status', BackgroundJobRunStatus::QUEUED)
                ->whereRaw('COALESCE(started_at, queued_at) < '.self::CUTOFF_FOR_QUEUE, self::cutoffBindings(self::STUCK_QUEUED_AFTER_MINUTES))));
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
                    ->orWhereRaw('started_at >= '.self::CUTOFF_FOR_QUEUE, self::cutoffBindings(self::STUCK_RUNNING_AFTER_MINUTES))),
            BackgroundJobRunStatus::QUEUED => $query
                ->where('status', BackgroundJobRunStatus::QUEUED)
                ->whereRaw(
                    '(COALESCE(started_at, queued_at) IS NULL OR COALESCE(started_at, queued_at) >= '.self::CUTOFF_FOR_QUEUE.')',
                    self::cutoffBindings(self::STUCK_QUEUED_AFTER_MINUTES),
                ),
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
                && $this->started_at->lt(self::stuckCutoff($this->queue, self::STUCK_RUNNING_AFTER_MINUTES)),
            BackgroundJobRunStatus::QUEUED => ($this->started_at ?? $this->queued_at)?->lt(self::stuckCutoff($this->queue, self::STUCK_QUEUED_AFTER_MINUTES)) ?? false,
            default => false,
        };
    }

    /**
     * Jobs on the long-running queue may run for up to their timeout, and those behind them wait at least as long,
     * so neither is stuck until that time has passed.
     */
    private static function stuckCutoff(?string $queue, int $defaultMinutes): Carbon
    {
        $minutes = $queue === JobQueue::LONG_RUNNING->value
            ? intdiv(JobQueue::LONG_RUNNING->timeoutSeconds(), 60) + self::LONG_RUNNING_GRACE_MINUTES
            : $defaultMinutes;

        return now('UTC')->subMinutes($minutes);
    }

    /**
     * @return array{string, Carbon, Carbon}
     */
    private static function cutoffBindings(int $defaultMinutes): array
    {
        return [
            JobQueue::LONG_RUNNING->value,
            self::stuckCutoff(JobQueue::LONG_RUNNING->value, $defaultMinutes),
            self::stuckCutoff(null, $defaultMinutes),
        ];
    }
}
