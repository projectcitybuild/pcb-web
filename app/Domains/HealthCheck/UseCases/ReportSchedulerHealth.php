<?php

namespace App\Domains\HealthCheck\UseCases;

use App\Domains\HealthCheck\Data\SchedulerHealthCheck;
use App\Domains\HealthCheck\HealthCheckReporter;

final class ReportSchedulerHealth
{
    public function execute(): void
    {
        $healthCheck = new SchedulerHealthCheck;
        if (! $healthCheck->enabled()) {
            return;
        }

        (new HealthCheckReporter(
            healthCheck: $healthCheck,
        ))->success();
    }
}
