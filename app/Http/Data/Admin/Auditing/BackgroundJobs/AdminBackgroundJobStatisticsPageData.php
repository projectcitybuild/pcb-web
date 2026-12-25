<?php

namespace App\Http\Data\Admin\Auditing\BackgroundJobs;

use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use Spatie\LaravelData\Data;

final class AdminBackgroundJobStatisticsPageData extends Data
{
    /**
     * @param  list<array{
     *     jobName: string,
     *     processed: int,
     *     failed: int,
     *     failureRate: float|null,
     *     medianDurationMs: int|null,
     *     p95DurationMs: int|null,
     *     lastSucceededAt: string|null,
     *     lastFailedAt: string|null
     * }>  $jobs
     */
    public function __construct(
        public BackgroundJobRange $range,
        public array $jobs,
    ) {}
}
