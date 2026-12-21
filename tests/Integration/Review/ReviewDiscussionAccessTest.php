<?php

use App\Domains\Permissions\WebReviewPermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Illuminate\Testing\Fluent\AssertableJson as Assert;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false]);
});

function discussionWithMessage(BuilderRankApplication $application, string $content): ReviewDiscussion
{
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active()->create();
    ReviewDiscussionMessage::factory()->create([
        'review_discussion_id' => $discussion->id,
        'content' => $content,
    ]);

    return $discussion;
}

it('shows the discussion to an architect viewing another applicant\'s application', function () {
    $architect = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    discussionWithMessage($application, 'Looks good to me');

    $this->actingAs($architect)
        ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewDiscussion', true)
            ->where('discussion.status', 'active')
            ->where('discussion.messages.0.content', 'Looks good to me'));
});

it('hides the discussion from a staff member without build rank review permission', function () {
    $staff = $this->createStaffAccountWithPermissions([WebReviewPermission::PLAYER_REPORTS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    discussionWithMessage($application, 'Internal architect note');

    $this->actingAs($staff)
        ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
        ->assertForbidden();

    $this->actingAs($staff)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES, $application))
        ->assertForbidden();
});

it('never exposes the discussion to the applicant, even with architect permissions', function () {
    $applicantArchitect = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for($applicantArchitect)->create();
    discussionWithMessage($application, 'Internal architect note');

    $this->actingAs($applicantArchitect)
        ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewDiscussion', false)
            ->where('discussion', null));

    $this->actingAs($applicantArchitect)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES, $application))
        ->assertForbidden();
});

it('keeps the applicant status page free of internal discussion content', function () {
    $applicant = Account::factory()->create();
    $application = BuilderRankApplication::factory()->for($applicant)->create();
    discussionWithMessage($application, 'Internal architect note');

    $this->actingAs($applicant)
        ->get(route(RoutesWebFront::FRONT_RANK_UP_STATUS, $application))
        ->assertOk()
        ->assertDontSee('Internal architect note');
});

it('shows an architect that no discussion exists yet without exposing anything', function () {
    $architect = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->actingAs($architect)
        ->get(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_SHOW, $application))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canViewDiscussion', true)
            ->where('discussion', null));
});

it('pages the latest messages and then older ones in chronological order', function () {
    $architect = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active()->create();

    foreach (range(1, 60) as $position) {
        ReviewDiscussionMessage::factory()->create([
            'review_discussion_id' => $discussion->id,
            'content' => "message {$position}",
            'discord_created_at' => now()->subMinutes(61 - $position),
        ]);
    }

    $latest = $this->actingAs($architect)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES, $application))
        ->assertOk();

    expect($latest->json('messages'))->toHaveCount(50)
        ->and($latest->json('messages.0.content'))->toBe('message 11')
        ->and($latest->json('messages.49.content'))->toBe('message 60')
        ->and($latest->json('next_cursor'))->not->toBeNull();

    $older = $this->actingAs($architect)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES, [
            'application' => $application,
            'cursor' => $latest->json('next_cursor'),
        ]))
        ->assertOk();

    expect($older->json('messages'))->toHaveCount(10)
        ->and($older->json('messages.0.content'))->toBe('message 1')
        ->and($older->json('messages.9.content'))->toBe('message 10')
        ->and($older->json('next_cursor'))->toBeNull();
});

it('returns not found for discussion messages when the application has no discussion', function () {
    $architect = $this->createStaffAccountWithPermissions([WebReviewPermission::BUILD_RANK_APPS_VIEW->value]);
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->actingAs($architect)
        ->getJson(route(RoutesWebAdmin::REVIEW_BUILDER_RANKS_DISCUSSION_MESSAGES, $application))
        ->assertNotFound();
});
