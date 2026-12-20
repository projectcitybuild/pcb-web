<?php

namespace App\Models;

use App\Domains\BackgroundJobs\Data\ScheduledTaskRunStatus;
use Database\Factories\ScheduledTaskRunFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasVersion4Uuids as HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * One run of a scheduled task, recorded from the scheduler's own events.
 */
class ScheduledTaskRun extends Model
{
    /** @use HasFactory<ScheduledTaskRunFactory> */
    use HasFactory;
    use HasUuids;
    use Prunable;

    protected $fillable = [
        'task_id',
        'task_name',
        'status',
        'ran_in_background',
        'exit_code',
        'exception_class',
        'started_at',
        'finished_at',
        'duration_ms',
    ];
    protected $casts = [
        'status' => ScheduledTaskRunStatus::class,
        'ran_in_background' => 'boolean',
        'exit_code' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'duration_ms' => 'integer',
    ];

    public function prunable(): Builder
    {
        return self::where('started_at', '<=', now()->subMonths(1));
    }
}
