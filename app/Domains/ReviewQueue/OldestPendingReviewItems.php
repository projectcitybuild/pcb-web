<?php

namespace App\Domains\ReviewQueue;

use App\Domains\MinecraftPlayerReports\Data\PlayerReportVisibility;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\PlayerReport;
use App\Models\SecurityAlert;
use App\Models\StaffApplication;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * When the longest-waiting item in each review queue arrived, so reviewers can see
 * how stale a queue is rather than only how long it is.
 *
 * Each queue matches the items counted by PendingReviewCounts.
 */
final class OldestPendingReviewItems
{
    public function banAppeal(): ?CarbonImmutable
    {
        return $this->oldestCreatedAt(BanAppeal::pending());
    }

    public function builderRankApplication(): ?CarbonImmutable
    {
        return $this->oldestCreatedAt(BuilderRankApplication::pending());
    }

    public function staffApplication(): ?CarbonImmutable
    {
        return $this->oldestCreatedAt(StaffApplication::pending());
    }

    /**
     * @param  bool  $includeAdministratorOnly  Whether reports restricted to administrators are considered.
     */
    public function playerReport(bool $includeAdministratorOnly): ?CarbonImmutable
    {
        return $this->oldestCreatedAt(
            PlayerReport::open()->when(
                ! $includeAdministratorOnly,
                fn (Builder $query) => $query->where('visibility', PlayerReportVisibility::STANDARD->value),
            ),
        );
    }

    public function securityAlert(): ?CarbonImmutable
    {
        return $this->oldestCreatedAt(
            SecurityAlert::query()->whereIn('status', [
                SecurityAlertStatus::OPEN->value,
                SecurityAlertStatus::INVESTIGATING->value,
            ]),
        );
    }

    private function oldestCreatedAt(Builder $query): ?CarbonImmutable
    {
        $oldest = $query->min('created_at');

        return $oldest === null ? null : CarbonImmutable::parse($oldest);
    }
}
