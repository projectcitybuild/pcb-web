<?php

use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportStatus;
use App\Domains\MinecraftPlayerReports\Data\PlayerReportVisibility;
use App\Domains\ReviewQueue\PendingReviewCounts;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\BuilderRankApplication;
use App\Models\PlayerReport;
use App\Models\SecurityAlert;
use App\Models\StaffApplication;
use Illuminate\Support\Facades\DB;

function countQueriesDuring(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

it('serves repeated reads from the cache', function () {
    $counts = app(PendingReviewCounts::class);
    BanAppeal::factory()->create(['status' => BanAppealStatus::PENDING]);

    expect($counts->banAppeals())->toBe(1);

    $queries = countQueriesDuring(function () use ($counts) {
        expect($counts->banAppeals())->toBe(1);
        expect($counts->builderRankApplications())->toBe(0);
        expect($counts->securityAlerts())->toBe(0);
    });

    // Only the two counts that were not cached yet hit the database.
    expect($queries)->toBe(2);
});

it('refreshes ban appeal counts when an appeal is created, decided or deleted', function () {
    $counts = app(PendingReviewCounts::class);
    expect($counts->banAppeals())->toBe(0);

    $appeal = BanAppeal::factory()->create(['status' => BanAppealStatus::PENDING]);
    expect($counts->banAppeals())->toBe(1);

    $appeal->update(['status' => BanAppealStatus::DENIED]);
    expect($counts->banAppeals())->toBe(0);

    $appeal->update(['status' => BanAppealStatus::PENDING]);
    expect($counts->banAppeals())->toBe(1);

    $appeal->delete();
    expect($counts->banAppeals())->toBe(0);
});

it('refreshes builder rank application counts when the status changes', function () {
    $counts = app(PendingReviewCounts::class);
    $application = BuilderRankApplication::factory()->create([
        'account_id' => Account::factory(),
        'status' => ApplicationStatus::PENDING,
    ]);
    expect($counts->builderRankApplications())->toBe(1);

    $application->update(['status' => ApplicationStatus::APPROVED]);

    expect($counts->builderRankApplications())->toBe(0);
});

it('refreshes staff application counts when the status changes', function () {
    $counts = app(PendingReviewCounts::class);
    $application = StaffApplication::factory()->create();
    expect($counts->staffApplications())->toBe(1);

    $application->update(['status' => StaffApplicationStatus::DENIED]);

    expect($counts->staffApplications())->toBe(0);
});

it('refreshes security alert counts when the status changes', function () {
    $counts = app(PendingReviewCounts::class);
    $alert = SecurityAlert::factory()->create(['status' => 'open']);
    expect($counts->securityAlerts())->toBe(1);

    $alert->update(['status' => 'investigating']);
    expect($counts->securityAlerts())->toBe(1);

    $alert->update(['status' => 'closed']);
    expect($counts->securityAlerts())->toBe(0);
});

it('counts administrator-only player reports separately from standard ones', function () {
    $counts = app(PendingReviewCounts::class);
    PlayerReport::factory()->create([
        'status' => PlayerReportStatus::OPEN,
        'visibility' => PlayerReportVisibility::STANDARD,
    ]);
    $adminReport = PlayerReport::factory()->create([
        'status' => PlayerReportStatus::OPEN,
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
    ]);

    expect($counts->playerReports(includeAdministratorOnly: false))->toBe(1)
        ->and($counts->playerReports(includeAdministratorOnly: true))->toBe(2);

    $adminReport->update(['visibility' => PlayerReportVisibility::STANDARD]);

    expect($counts->playerReports(includeAdministratorOnly: false))->toBe(2)
        ->and($counts->playerReports(includeAdministratorOnly: true))->toBe(2);

    $adminReport->update(['status' => PlayerReportStatus::COMPLETED]);

    expect($counts->playerReports(includeAdministratorOnly: false))->toBe(1)
        ->and($counts->playerReports(includeAdministratorOnly: true))->toBe(1);
});

it('keeps the cache when an unrelated attribute changes', function () {
    $counts = app(PendingReviewCounts::class);
    $alert = SecurityAlert::factory()->create(['status' => 'open'])->fresh();
    expect($counts->securityAlerts())->toBe(1);

    $queriesForUpdateAlone = countQueriesDuring(fn () => $alert->update(['occurrence_count' => 4]));
    $queries = countQueriesDuring(function () use ($alert, $counts) {
        $alert->update(['occurrence_count' => 5]);
        $counts->securityAlerts();
    });

    expect($queries)->toBe($queriesForUpdateAlone);
});

it('does not bust the cache before the surrounding transaction commits', function () {
    $counts = app(PendingReviewCounts::class);
    expect($counts->banAppeals())->toBe(0);

    $queriesAfterWrite = null;
    DB::transaction(function () use ($counts, &$queriesAfterWrite) {
        BanAppeal::factory()->create(['status' => BanAppealStatus::PENDING]);
        $queriesAfterWrite = countQueriesDuring(fn () => $counts->banAppeals());
    });

    expect($queriesAfterWrite)->toBe(0)
        ->and($counts->banAppeals())->toBe(1);
});
