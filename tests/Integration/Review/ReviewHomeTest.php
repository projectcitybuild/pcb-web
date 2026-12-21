<?php

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\PlayerReports\Data\PlayerReportVisibility;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\Permission;
use App\Models\PlayerReport;
use App\Models\Role;
use App\Models\SecurityAlert;
use App\Models\StaffApplication;
use Illuminate\Testing\Fluent\AssertableJson as Assert;

function reviewerWithPermissions(WebReviewPermission ...$permissions): Account
{
    $reviewer = Account::factory()->hasFinishedTotp()->create();
    $role = Role::factory()->staff()->create();

    foreach ($permissions as $permission) {
        $role->permissions()->attach(Permission::create(['name' => $permission->value])->id);
    }
    $reviewer->roles()->attach($role->id);

    return $reviewer;
}

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    $this->freezeTime();
});

it('redirects guests to the login page', function () {
    $this->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('forbids accounts without any review permission', function () {
    $member = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($member)
        ->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertForbidden();
});

it('shows when the oldest pending staff application arrived', function () {
    $reviewer = reviewerWithPermissions(WebReviewPermission::STAFF_APPS_VIEW);
    StaffApplication::factory()->approved()->create(['created_at' => now()->subDays(20)]);
    StaffApplication::factory()->create(['created_at' => now()->subDays(6)]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('oldestPending.pending_staff_apps', now()->subDays(6)->toIso8601String())
            ->etc()
        );
});

it('shows when the oldest undecided ban appeal arrived', function () {
    $reviewer = reviewerWithPermissions(WebReviewPermission::BAN_APPEALS_VIEW);
    BanAppeal::factory()->denied()->create(['created_at' => now()->subDays(30)]);
    BanAppeal::factory()->create(['created_at' => now()->subDays(4)]);
    BanAppeal::factory()->create(['created_at' => now()->subDay()]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('oldestPending.pending_appeals', now()->subDays(4)->toIso8601String())
            ->where('oldestPending.pending_build_rank_apps', null)
            ->etc()
        );
});

it('hides the oldest item of queues the reviewer cannot view', function () {
    $reviewer = reviewerWithPermissions(WebReviewPermission::BAN_APPEALS_VIEW);
    SecurityAlert::factory()->create(['status' => 'open']);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertInertia(fn (Assert $page) => $page
            ->where('oldestPending.pending_security_alerts', null)
            ->etc()
        );
});

it('ignores administrator-only player reports for other reviewers', function () {
    $reviewer = reviewerWithPermissions(WebReviewPermission::PLAYER_REPORTS_VIEW);
    PlayerReport::factory()->create([
        'visibility' => PlayerReportVisibility::ADMINISTRATORS,
        'created_at' => now()->subDays(10),
    ]);
    PlayerReport::factory()->create(['created_at' => now()->subDays(2)]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_INDEX))
        ->assertInertia(fn (Assert $page) => $page
            ->where('oldestPending.pending_player_reports', now()->subDays(2)->toIso8601String())
            ->etc()
        );
});
