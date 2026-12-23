<?php

namespace App\Http\Data;

use App\Domains\BackgroundJobs\Data\BackgroundJobRange;
use Spatie\LaravelData\Data;

final class AdminBackgroundJobOverviewPageData extends Data
{
    public function __construct(
        public BackgroundJobRange $range,
        public ?string $queue,
        public AdminBackgroundJobDashboardData $dashboard,
    ) {}
}
