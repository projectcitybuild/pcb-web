<?php

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppApprovedNotification;
use App\Domains\StaffApplications\Notifications\StaffAppDeclinedNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use App\Models\StaffApplication;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
    Notification::fake();
});

it('hides staff applications from staff without the review permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create();
    ReviewDiscussion::factory()->forDiscussable($application)->active()->create();

    $this->actingAs($staff)->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX))->assertForbidden();
    $this->actingAs($staff)->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))->assertForbidden();
    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES, $application))
        ->assertForbidden();
});

it('filters staff applications to open or completed applications', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $pendingApplication = StaffApplication::factory()->create();
    $approvedApplication = StaffApplication::factory()->approved()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX, ['status' => 'open']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pendingApplication->id);

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX, ['status' => 'completed']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $approvedApplication->id);
});

it('shows the application and its discussion to a reviewer', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create(['services_used' => ['minecraft', 'website']]);
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active()->create();
    ReviewDiscussionMessage::factory()->create([
        'review_discussion_id' => $discussion->id,
        'content' => 'They were great at the last event',
    ]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('StaffApplications/StaffApplicationShow')
            ->where('application.services_used', ['Minecraft (in-game)', 'Website'])
            ->where('canViewDiscussion', true)
            ->where('canDecide', false)
            ->where('discussion.messages.0.content', 'They were great at the last event'));
});

it('never exposes the discussion to the applicant, even with reviewer permissions', function () {
    $applicantReviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->for($applicantReviewer)->create();
    ReviewDiscussion::factory()->forDiscussable($application)->active()->create();

    $this->actingAs($applicantReviewer)
        ->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewDiscussion', false)
            ->where('discussion', null));

    $this->actingAs($applicantReviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES, $application))
        ->assertForbidden();
});

it('requires the decide permission to approve or deny', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($reviewer)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_APPROVE, $application))
        ->assertForbidden();
    $this->actingAs($reviewer)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), ['deny_reason' => 'No'])
        ->assertForbidden();

    expect($application->refresh()->status)->toBe(StaffApplicationStatus::PENDING);
});

it('approves an application and emails the applicant', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_APPROVE, $application))
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application));

    $application->refresh();
    expect($application->status)->toBe(StaffApplicationStatus::APPROVED)
        ->and($application->closed_at)->not->toBeNull();
    Notification::assertSentTo($application->account, StaffAppApprovedNotification::class);
});

it('denies an application with a reason and emails the applicant', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application))
        ->assertSessionHasErrors('deny_reason');

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), ['deny_reason' => 'Please gain more experience first'])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application));

    $application->refresh();
    expect($application->status)->toBe(StaffApplicationStatus::DENIED)
        ->and($application->denied_reason)->toBe('Please gain more experience first');
    Notification::assertSentTo($application->account, StaffAppDeclinedNotification::class);
});

it('cannot change the decision on a closed application', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->approved()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), ['deny_reason' => 'Changed our minds'])
        ->assertStatus(409);

    expect($application->refresh()->status)->toBe(StaffApplicationStatus::APPROVED);
    Notification::assertNothingSent();
});
