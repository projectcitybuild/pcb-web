<?php

namespace App\Domains\BackgroundJobs\UseCases;

use App\Domains\BackgroundJobs\Data\BackgroundJobRunStatus;
use App\Models\BackgroundJobRun;
use Illuminate\Support\Facades\Artisan;

/**
 * Requeues failed runs whose failed job is still stored.
 */
final class RetryBackgroundJobRuns
{
    public function canRetry(BackgroundJobRun $run): bool
    {
        return $run->status === BackgroundJobRunStatus::FAILED
            && $run->failed_job_uuid !== null
            && app('queue.failer')->find($run->failed_job_uuid) !== null;
    }

    /**
     * The run must pass canRetry() first.
     */
    public function retry(BackgroundJobRun $run): void
    {
        Artisan::call('queue:retry', ['id' => $run->failed_job_uuid]);
    }

    /**
     * Requeue every given run that can still be retried, skipping the rest.
     *
     * @param  list<string>  $runIds
     * @return int The number of runs that were requeued.
     */
    public function retryMany(array $runIds): int
    {
        $failedJobUuids = BackgroundJobRun::query()
            ->retryable()
            ->whereKey($runIds)
            ->pluck('failed_job_uuid')
            ->all();

        if ($failedJobUuids !== []) {
            Artisan::call('queue:retry', ['id' => $failedJobUuids]);
        }

        return count($failedJobUuids);
    }
}
