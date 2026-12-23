<?php

use App\Domains\Permissions\WebReviewPermission;
use App\Domains\StaffApplications\Data\StaffApplicationStatus;
use App\Domains\StaffApplications\Notifications\StaffAppApprovedNotification;
use App\Domains\StaffApplications\Notifications\StaffAppDeclinedNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use App\Models\StaffApplication;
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
});

it('redirects guests to the login page', function () {
    $application = StaffApplication::factory()->create();

    $this->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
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

it('passes the selected status filter to the staff application list page', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);

    $this->actingAs($reviewer)
        ->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX, ['status' => 'open']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('StaffApplications/StaffApplicationList')
            ->where('filters.status', 'open')
            ->missing('applications'));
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

it('returns the discussion messages and thread link to a reviewer', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active('200000000000000001')->create();
    ReviewDiscussionMessage::factory()->create([
        'review_discussion_id' => $discussion->id,
        'content' => 'Strong events experience',
    ]);

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES, $application))
        ->assertOk()
        ->assertJsonPath('id', $discussion->id)
        ->assertJsonPath('thread_url', 'https://discord.com/channels/100000000000000000/200000000000000001')
        ->assertJsonPath('messages.0.content', 'Strong events experience')
        ->assertJsonPath('next_cursor', null);
});

it('omits the thread link while the Discord thread is still being created', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create();
    ReviewDiscussion::factory()->forDiscussable($application)->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES, $application))
        ->assertOk()
        ->assertJsonPath('status', 'creating')
        ->assertJsonPath('thread_url', null)
        ->assertJsonPath('messages', []);
});

it('returns not found for discussion messages when the application has no discussion', function () {
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DISCUSSION_MESSAGES, $application))
        ->assertNotFound();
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
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))
        ->assertSessionHas('success', 'Application approved and closed');

    $application->refresh();
    expect($application->status)->toBe(StaffApplicationStatus::APPROVED)
        ->and($application->closed_at)->not->toBeNull();
    $audit = $application->audits()->where('event', 'approved')->sole();
    expect($audit->user_id)->toBe($decider->id)
        ->and($audit->new_values)->toBe(['status' => 'approved']);
    Notification::assertSentTo($application->account, StaffAppApprovedNotification::class);
});

it('denies an application with a reason and emails the applicant', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), ['deny_reason' => 'Please gain more experience first'])
        ->assertRedirect(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application));

    $application->refresh();
    expect($application->status)->toBe(StaffApplicationStatus::DENIED)
        ->and($application->denied_reason)->toBe('Please gain more experience first');
    $audit = $application->audits()->where('event', 'denied')->sole();
    expect($audit->user_id)->toBe($decider->id)
        ->and($audit->new_values)->toBe(['status' => 'denied']);
    Notification::assertSentTo($application->account, StaffAppDeclinedNotification::class);
});

it('rejects a denial without a reason or with an overly long reason', function (array $payload, string $message) {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), $payload)
        ->assertSessionHasErrors(['deny_reason' => $message]);

    expect($application->refresh()->status)->toBe(StaffApplicationStatus::PENDING);
    Notification::assertNothingSent();
})->with([
    'missing reason' => [[], 'The deny reason field is required.'],
    'reason over 5000 characters' => [['deny_reason' => str_repeat('a', 5001)], 'The deny reason may not be greater than 5000 characters.'],
]);

it('cannot approve an application that was already denied', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->denied()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_APPROVE, $application))
        ->assertConflict();

    expect($application->refresh()->status)->toBe(StaffApplicationStatus::DENIED)
        ->and($application->audits()->where('event', 'approved')->exists())->toBeFalse();
    Notification::assertNothingSent();
});

it('cannot change the decision on a closed application', function () {
    $decider = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_DECIDE->value]);
    $application = StaffApplication::factory()->approved()->create();

    $this->actingAs($decider)
        ->post(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_DENY, $application), ['deny_reason' => 'Changed our minds'])
        ->assertConflict();

    expect($application->refresh()->status)->toBe(StaffApplicationStatus::APPROVED);
    Notification::assertNothingSent();
});

it('hides applicant emails from staff without email permission', function () {
    config(['inertia.ssr.enabled' => false]);
    $reviewer = $this->createStaffAccountWithPermissions([WebReviewPermission::STAFF_APPS_VIEW->value]);
    $applicant = Account::factory()->create(['email' => 'private-applicant@example.test']);
    $application = StaffApplication::factory()->for($applicant)->create();

    $this->actingAs($reviewer)
        ->getJson(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_INDEX))
        ->assertOk()
        ->assertJsonPath('data.0.id', $application->id)
        ->assertDontSee('private-applicant@example.test');
    $this->get(route(RoutesWebAdmin::REVIEW_STAFF_APPLICATIONS_SHOW, $application))
        ->assertOk()
        ->assertDontSee('private-applicant@example.test');
});
