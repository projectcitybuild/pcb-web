<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\MinecraftBuilderRankApplications\Data\ApplicationStatus;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppApprovedNotification;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppDeclinedNotification;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ExternalAccount;
use App\Models\Role;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config([
        'inertia.ssr.enabled' => false,
        'audit.console' => true,
    ]);
    Notification::fake();
    Bus::fake([SyncDiscordRoleJob::class]);
});

function builderRankDecisionUrl(BuilderRankApplication $application, string $decision): string
{
    return route($decision === 'approve' ? RoutesWebAdmin::REVIEW_BUILDER_RANKS_APPROVE : RoutesWebAdmin::REVIEW_BUILDER_RANKS_DENY, $application);
}

function builderRankDecider(): Account
{
    return test()->createStaffAccountWithPermissions([
        WebReviewPermission::BUILD_RANK_APPS_VIEW->value,
        WebReviewPermission::BUILD_RANK_APPS_DECIDE->value,
    ]);
}

describe('index', function () {
    it('redirects guests to the login page', function () {
        $this->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX))
            ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
    });

    it('forbids reviewers without the build rank view permission', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX))
            ->assertForbidden();
    });

    it('filters builder rank applications to open or completed applications', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
        $pendingApplication = BuilderRankApplication::factory()->create();
        $approvedApplication = BuilderRankApplication::factory()->approved()->create();

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX, ['status' => 'open']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pendingApplication->id);

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX, ['status' => 'completed']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $approvedApplication->id);
    });

    it('lists pending applications before closed ones when no filter is chosen', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
        $newerClosedApplication = BuilderRankApplication::factory()->denied()->create(['created_at' => now()]);
        $olderPendingApplication = BuilderRankApplication::factory()->create(['created_at' => now()->subWeek()]);

        $this->actingAs($reviewer)
            ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX))
            ->assertOk()
            ->assertJsonPath('data.0.id', $olderPendingApplication->id)
            ->assertJsonPath('data.1.id', $newerClosedApplication->id);
    });

    it('passes the selected status filter to the builder rank application page', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX, ['status' => 'completed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BuilderRankApplications/BuilderRankApplicationList')
                ->where('filters.status', 'completed')
                ->etc()
            );
    });
});

describe('approve', function () {
    it('forbids reviewers who can view but not decide', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
        $application = BuilderRankApplication::factory()->create();
        $buildRole = Role::factory()->architect()->create();

        $this->actingAs($reviewer)
            ->post(builderRankDecisionUrl($application, 'approve'), ['promote_role' => $buildRole->id])
            ->assertForbidden();

        expect($application->refresh()->status)->toBe(ApplicationStatus::PENDING);
        Notification::assertNothingSent();
    });

    it('requires a role to promote to', function () {
        $application = BuilderRankApplication::factory()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'approve'))
            ->assertSessionHasErrors(['promote_role' => 'The promote role field is required.']);

        expect($application->refresh()->status)->toBe(ApplicationStatus::PENDING);
    });

    it('rejects promotion to a role that is not a build role', function () {
        $application = BuilderRankApplication::factory()->create();
        $staffRole = Role::factory()->staff()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'approve'), ['promote_role' => $staffRole->id])
            ->assertSessionHasErrors(['promote_role' => 'The selected promote role is invalid.']);

        expect($application->refresh()->status)->toBe(ApplicationStatus::PENDING)
            ->and($application->account->roles()->whereKey($staffRole->id)->exists())->toBeFalse();
        Notification::assertNothingSent();
    });

    it('closes the application, replaces the applicant\'s build role and notifies them', function () {
        $this->freezeSecond();
        $decider = builderRankDecider();
        $applicant = Account::factory()->create();
        $donorRole = Role::factory()->donor()->create();
        $previousBuildRole = Role::factory()->create(['name' => 'intern', 'role_type' => 'build']);
        $promotedRole = Role::factory()->create(['name' => 'builder', 'role_type' => 'build']);
        $applicant->roles()->attach([$donorRole->id, $previousBuildRole->id]);
        $discordAccount = ExternalAccount::factory()->for($applicant)->create();
        $application = BuilderRankApplication::factory()->for($applicant)->create();

        $this->actingAs($decider)
            ->post(builderRankDecisionUrl($application, 'approve'), ['promote_role' => $promotedRole->id])
            ->assertRedirect(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
            ->assertSessionHas('success', 'Application approved and closed');

        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::APPROVED)
            ->and($application->closed_at->equalTo(now()))->toBeTrue()
            ->and($applicant->roles()->pluck('roles.id')->sort()->values()->all())
            ->toBe(collect([$donorRole->id, $promotedRole->id])->sort()->values()->all());

        $decisionAudit = $application->audits()->where('event', 'approved')->sole();
        expect($decisionAudit->user_id)->toBe($decider->id)
            ->and($decisionAudit->old_values)->toBe(['status' => 'pending'])
            ->and($decisionAudit->new_values)->toBe(['status' => 'approved']);
        expect($applicant->audits()->where('event', 'sync')->exists())->toBeTrue();

        Notification::assertSentTo(
            $applicant,
            BuilderRankAppApprovedNotification::class,
            fn (BuilderRankAppApprovedNotification $notification): bool => str_contains(
                implode(' ', $notification->toMail($applicant)->introLines),
                "you've been promoted to builder",
            ),
        );
        Bus::assertDispatched(
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === $discordAccount->provider_user_id,
        );
    });

    it('does not sync Discord roles when the applicant has no linked Discord account', function () {
        $application = BuilderRankApplication::factory()->create();
        $buildRole = Role::factory()->architect()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'approve'), ['promote_role' => $buildRole->id])
            ->assertRedirect(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application));

        expect($application->account->roles()->whereKey($buildRole->id)->exists())->toBeTrue();
        Bus::assertNotDispatched(SyncDiscordRoleJob::class);
    });

    it('refuses to approve an application that was already decided', function () {
        $application = BuilderRankApplication::factory()->denied()->create();
        $buildRole = Role::factory()->architect()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'approve'), ['promote_role' => $buildRole->id])
            ->assertConflict();

        expect($application->refresh()->status)->toBe(ApplicationStatus::DENIED)
            ->and($application->account->roles()->whereKey($buildRole->id)->exists())->toBeFalse()
            ->and($application->audits()->where('event', 'approved')->exists())->toBeFalse();
        Notification::assertNothingSent();
        Bus::assertNotDispatched(SyncDiscordRoleJob::class);
    });
});

describe('deny', function () {
    it('forbids reviewers who can view but not decide', function () {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
        $application = BuilderRankApplication::factory()->create();

        $this->actingAs($reviewer)
            ->post(builderRankDecisionUrl($application, 'deny'), ['deny_reason' => 'Not yet'])
            ->assertForbidden();

        expect($application->refresh()->status)->toBe(ApplicationStatus::PENDING);
        Notification::assertNothingSent();
    });

    it('requires a reason', function () {
        $application = BuilderRankApplication::factory()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'deny'))
            ->assertSessionHasErrors(['deny_reason' => 'The deny reason field is required.']);

        expect($application->refresh()->status)->toBe(ApplicationStatus::PENDING);
        Notification::assertNothingSent();
    });

    it('closes the application with the reason and notifies the applicant', function () {
        $this->freezeSecond();
        $decider = builderRankDecider();
        $application = BuilderRankApplication::factory()->create();

        $this->actingAs($decider)
            ->post(builderRankDecisionUrl($application, 'deny'), ['deny_reason' => 'Needs more detailing'])
            ->assertRedirect(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
            ->assertSessionHas('success', 'Application denied and closed');

        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::DENIED)
            ->and($application->denied_reason)->toBe('Needs more detailing')
            ->and($application->closed_at->equalTo(now()))->toBeTrue();

        $decisionAudit = $application->audits()->where('event', 'denied')->sole();
        expect($decisionAudit->user_id)->toBe($decider->id)
            ->and($decisionAudit->old_values)->toBe(['status' => 'pending'])
            ->and($decisionAudit->new_values)->toBe(['status' => 'denied']);

        Notification::assertSentTo(
            $application->account,
            BuilderRankAppDeclinedNotification::class,
            fn (BuilderRankAppDeclinedNotification $notification): bool => in_array(
                'Needs more detailing',
                $notification->toMail($application->account)->introLines,
                true,
            ),
        );
    });

    it('refuses to deny an application that was already decided', function () {
        $application = BuilderRankApplication::factory()->approved()->create();

        $this->actingAs(builderRankDecider())
            ->post(builderRankDecisionUrl($application, 'deny'), ['deny_reason' => 'Changed our minds'])
            ->assertConflict();

        expect($application->refresh()->status)->toBe(ApplicationStatus::APPROVED)
            ->and($application->denied_reason)->toBeNull();
        Notification::assertNothingSent();
    });
});

describe('show', function () {
    it('shows the applicant\'s full email only to staff allowed to view emails', function (array $extraPermissions, string $expectedEmail) {
        $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value, ...$extraPermissions]);
        $application = BuilderRankApplication::factory()
            ->for(Account::factory()->state(['email' => 'alice@example.com']))
            ->create();

        $this->actingAs($reviewer)
            ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('application.account.email', $expectedEmail));
    })->with([
        'without the email permission' => [[], 'a****@example.com'],
        'with the email permission' => [[WebManagePermission::ACCOUNTS_VIEW_EMAIL->value], 'alice@example.com'],
    ]);
});

it('gives the builder rank review routes distinct names', function () {
    $application = BuilderRankApplication::factory()->create();

    expect(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_INDEX, absolute: false))->toBe('/review/builder-ranks')
        ->and(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_APPROVE, $application, absolute: false))->toBe("/review/builder-ranks/{$application->id}/approve")
        ->and(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DENY, $application, absolute: false))->toBe("/review/builder-ranks/{$application->id}/deny");
});
