<?php

namespace App\Domains\ReviewQueue;

use App\Domains\MinecraftPlayerReports\Data\PlayerReportVisibility;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\PlayerReport;
use App\Models\SecurityAlert;
use App\Models\StaffApplication;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cached counts of items awaiting review, shown as badges in the admin sidebar.
 *
 * Entries are busted by PendingReviewCountsObserver whenever a counted model
 * changes. The short TTL is only a safety net for writes that bypass model
 * events (bulk queries, manual database edits).
 */
final class PendingReviewCounts
{
    public const CACHE_TTL_SECONDS = 60;
    private const KEY_PREFIX = 'admin:pending-review-counts:';
    private const BAN_APPEALS = 'ban-appeals';
    private const BUILDER_RANK_APPLICATIONS = 'builder-rank-applications';
    private const PLAYER_REPORTS_STANDARD = 'player-reports:standard';
    private const PLAYER_REPORTS_ALL = 'player-reports:all';
    private const SECURITY_ALERTS = 'security-alerts';
    private const STAFF_APPLICATIONS = 'staff-applications';

    public function banAppeals(): int
    {
        return $this->remember(self::BAN_APPEALS, fn (): int => BanAppeal::pending()->count());
    }

    public function builderRankApplications(): int
    {
        return $this->remember(
            self::BUILDER_RANK_APPLICATIONS,
            fn (): int => BuilderRankApplication::pending()->count(),
        );
    }

    public function staffApplications(): int
    {
        return $this->remember(
            self::STAFF_APPLICATIONS,
            fn (): int => StaffApplication::pending()->count(),
        );
    }

    /**
     * @param  bool  $includeAdministratorOnly  Whether reports restricted to administrators are counted.
     */
    public function playerReports(bool $includeAdministratorOnly): int
    {
        return $this->remember(
            $includeAdministratorOnly ? self::PLAYER_REPORTS_ALL : self::PLAYER_REPORTS_STANDARD,
            fn (): int => PlayerReport::open()
                ->when(
                    ! $includeAdministratorOnly,
                    fn ($query) => $query->where('visibility', PlayerReportVisibility::STANDARD->value),
                )
                ->count(),
        );
    }

    public function securityAlerts(): int
    {
        return $this->remember(
            self::SECURITY_ALERTS,
            fn (): int => SecurityAlert::query()
                ->whereIn('status', [
                    SecurityAlertStatus::OPEN->value,
                    SecurityAlertStatus::INVESTIGATING->value,
                ])
                ->count(),
        );
    }

    public function forget(): void
    {
        foreach ([
            self::BAN_APPEALS,
            self::BUILDER_RANK_APPLICATIONS,
            self::PLAYER_REPORTS_STANDARD,
            self::PLAYER_REPORTS_ALL,
            self::SECURITY_ALERTS,
            self::STAFF_APPLICATIONS,
        ] as $name) {
            Cache::forget(self::KEY_PREFIX.$name);
        }
    }

    /**
     * @param  Closure(): int  $count
     */
    private function remember(string $name, Closure $count): int
    {
        return (int) Cache::remember(self::KEY_PREFIX.$name, self::CACHE_TTL_SECONDS, $count);
    }
}
