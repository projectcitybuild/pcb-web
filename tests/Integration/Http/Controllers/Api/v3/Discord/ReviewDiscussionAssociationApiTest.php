<?php

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Tests\Support\DiscordIntegrationPassport;

uses(DiscordIntegrationPassport::class);

const ASSOCIATION_URL = 'http://api.localhost/v3/discord/review-discussions';
const ASSOCIATION_GUILD = '100000000000000000';
const ASSOCIATION_FORUM = '100000000000000002';
const ASSOCIATION_THREAD = '300000000000000004';
const ASSOCIATION_STARTER = '300000000000000003';

beforeEach(function () {
    $this->setUpDiscordIntegrationPassport();
    $client = $this->createDiscordIntegrationClient('CityBuild Review Discussions');
    config(['services.discord.passport_client_id' => (string) $client->getKey()]);
    $this->token = $this->issueDiscordIntegrationToken($client, 'discord.review-discussions.write');
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function associationPayload(BuilderRankApplication $application, array $overrides = []): array
{
    return array_merge([
        'discussable_type' => 'builder_rank_application',
        'discussable_id' => $application->id,
        'purpose' => 'review',
        'guild_id' => ASSOCIATION_GUILD,
        'parent_channel_id' => ASSOCIATION_FORUM,
        'thread_id' => ASSOCIATION_THREAD,
        'starter_message_id' => ASSOCIATION_STARTER,
    ], $overrides);
}

it('links an existing Discord thread to a build rank application', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application))
        ->assertOk()
        ->assertJson(['status' => 'active']);

    $discussion = $application->reviewDiscussions()->sole();

    expect($discussion->status)->toBe(ReviewDiscussionStatus::ACTIVE)
        ->and($discussion->external_thread_id)->toBe(ASSOCIATION_THREAD)
        ->and($discussion->external_starter_message_id)->toBe(ASSOCIATION_STARTER)
        ->and($discussion->external_guild_id)->toBe(ASSOCIATION_GUILD)
        ->and($discussion->external_channel_id)->toBe(ASSOCIATION_FORUM);
});

it('is idempotent when the same thread is associated again', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->withToken($this->token)->postJson(ASSOCIATION_URL, associationPayload($application))->assertOk();
    $this->withToken($this->token)->postJson(ASSOCIATION_URL, associationPayload($application))->assertOk();

    expect(ReviewDiscussion::count())->toBe(1);
});

it('rejects linking a subject that already has a different thread', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    ReviewDiscussion::factory()->forDiscussable($application)->active('300000000000000099')->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application))
        ->assertConflict();
});

it('rejects a thread that already belongs to another discussion', function () {
    $otherApplication = BuilderRankApplication::factory()->for(Account::factory())->create();
    ReviewDiscussion::factory()->forDiscussable($otherApplication)->active(ASSOCIATION_THREAD)->create();
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application))
        ->assertConflict();

    expect($application->reviewDiscussions()->count())->toBe(0);
});

it('rejects unsupported subject types and invalid identifiers', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application, ['discussable_type' => 'account']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['discussable_type' => 'The selected discussable type is invalid.']);

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application, ['thread_id' => 'not-a-snowflake']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['thread_id' => 'The thread id format is invalid.']);

    expect(ReviewDiscussion::count())->toBe(0);
});

it('links an existing Discord thread to a staff application', function () {
    $application = StaffApplication::factory()->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, [
            'discussable_type' => 'staff_application',
            'discussable_id' => $application->id,
            'purpose' => 'review',
            'guild_id' => ASSOCIATION_GUILD,
            'parent_channel_id' => ASSOCIATION_FORUM,
            'thread_id' => ASSOCIATION_THREAD,
            'starter_message_id' => ASSOCIATION_STARTER,
        ])
        ->assertOk()
        ->assertJson(['status' => 'active']);

    expect($application->reviewDiscussions()->sole())
        ->status->toBe(ReviewDiscussionStatus::ACTIVE)
        ->external_thread_id->toBe(ASSOCIATION_THREAD);
});

it('rejects unauthenticated association requests', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->postJson(ASSOCIATION_URL, associationPayload($application))->assertUnauthorized();

    expect(ReviewDiscussion::count())->toBe(0);
});

it('returns not found when the subject does not exist', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    $this->withToken($this->token)
        ->postJson(ASSOCIATION_URL, associationPayload($application, ['discussable_id' => $application->id + 1]))
        ->assertNotFound();

    expect(ReviewDiscussion::count())->toBe(0);
});
