<?php

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ExternalAccount;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Tests\Support\DiscordIntegrationPassport;

uses(DiscordIntegrationPassport::class);

const THREAD_ID = '100000000000000001';
const MESSAGE_ID = '200000000000000001';
const REVIEW_API_GUILD_ID = '100000000000000000';
const CHANNEL_ID = '100000000000000002';
const AUTHOR_ID = '400000000000000004';

beforeEach(function () {
    $this->setUpDiscordIntegrationPassport();
    $client = $this->createDiscordIntegrationClient('CityBuild Review Discussions');
    $this->client = $client;
    config(['services.discord.passport_client_id' => (string) $client->getKey()]);
    $this->token = $this->issueDiscordIntegrationToken($client, 'discord.review-discussions.write');
});

function activeReviewDiscussion(): ReviewDiscussion
{
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    return ReviewDiscussion::factory()->forDiscussable($application)->active(THREAD_ID)->create();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function messagePayload(array $overrides = []): array
{
    return array_merge([
        'guild_id' => REVIEW_API_GUILD_ID,
        'parent_channel_id' => CHANNEL_ID,
        'author' => [
            'discord_user_id' => AUTHOR_ID,
            'username' => 'builder',
            'display_name' => 'Builder',
            'avatar_url' => null,
            'is_bot' => false,
        ],
        'content' => 'Example discussion message',
        'created_at' => '2026-12-18T04:00:00Z',
        'edited_at' => null,
        'attachments' => [],
        'embeds' => [],
    ], $overrides);
}

function messageUrl(string $messageId = MESSAGE_ID): string
{
    return 'http://api.localhost/v3/discord/review-discussions/'.THREAD_ID.'/messages/'.$messageId;
}

it('rejects unauthenticated message sync requests', function () {
    $this->putJson(messageUrl(), messagePayload())->assertUnauthorized();
});

it('rejects tokens that lack the review discussion scope', function () {
    $token = $this->issueDiscordIntegrationToken($this->client, 'openid');

    $this->withToken($token)->putJson(messageUrl(), messagePayload())->assertForbidden();
});

it('returns not found for threads that are not registered', function () {
    $this->withToken($this->token)
        ->putJson('http://api.localhost/v3/discord/review-discussions/999999999999999999/messages/'.MESSAGE_ID, messagePayload())
        ->assertNotFound();
});

it('rejects messages whose guild or parent channel does not match the discussion', function () {
    activeReviewDiscussion();

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload(['parent_channel_id' => '999999999999999999']))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Thread does not belong to the given guild or channel.');

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload(['guild_id' => '999999999999999999']))
        ->assertUnprocessable();

    expect(ReviewDiscussionMessage::count())->toBe(0);
});

it('rejects invalid message payloads', function () {
    activeReviewDiscussion();

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload(['author' => ['discord_user_id' => 'not-a-snowflake']]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'author.discord_user_id' => 'The author.discord user id format is invalid.',
            'author.username' => 'The author.username field is required.',
            'author.is_bot' => 'The author.is bot field is required.',
        ]);

    expect(ReviewDiscussionMessage::count())->toBe(0);
});

it('stores a message and links it to a PCB account when the author is connected', function () {
    $this->travelTo('2026-12-18 06:00:00');
    $discussion = activeReviewDiscussion();
    $account = Account::factory()->create();
    ExternalAccount::factory()->for($account)->create([
        'provider' => ExternalAccount::PROVIDER_DISCORD,
        'provider_user_id' => AUTHOR_ID,
    ]);

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload())
        ->assertOk()
        ->assertExactJson(['id' => MESSAGE_ID, 'deleted' => false]);

    $message = ReviewDiscussionMessage::sole();

    expect($message->review_discussion_id)->toBe($discussion->id)
        ->and($message->external_message_id)->toBe(MESSAGE_ID)
        ->and($message->discord_author_id)->toBe(AUTHOR_ID)
        ->and($message->author_account_id)->toBe($account->id)
        ->and($message->content)->toBe('Example discussion message')
        ->and($discussion->refresh()->last_message_at->toIso8601String())->toBe('2026-12-18T04:00:00+00:00')
        ->and($discussion->last_synced_at->toDateTimeString())->toBe('2026-12-18 06:00:00');
});

it('does not duplicate a message when Discord delivers it twice', function () {
    activeReviewDiscussion();

    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();

    expect(ReviewDiscussionMessage::count())->toBe(1);
});

it('updates an edited message in place and keeps its original creation timestamp', function () {
    activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload([
            'content' => 'Edited message',
            'created_at' => '2026-12-18T09:00:00Z',
            'edited_at' => '2026-12-18T05:00:00Z',
        ]))
        ->assertOk();

    $message = ReviewDiscussionMessage::sole();

    expect($message->content)->toBe('Edited message')
        ->and($message->discord_created_at->toIso8601String())->toBe('2026-12-18T04:00:00+00:00')
        ->and($message->discord_edited_at->toIso8601String())->toBe('2026-12-18T05:00:00+00:00');
});

it('ignores an older edit that arrives after a newer one', function () {
    activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload([
        'content' => 'Newest',
        'edited_at' => '2026-12-18T06:00:00Z',
    ]))->assertOk();

    $this->withToken($this->token)->putJson(messageUrl(), messagePayload([
        'content' => 'Older',
        'edited_at' => '2026-12-18T05:00:00Z',
    ]))->assertOk();

    expect(ReviewDiscussionMessage::sole()->content)->toBe('Newest');
});

it('marks a deleted message as a tombstone without removing it', function () {
    activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();
    $this->travelTo('2026-12-18 07:00:00');

    $this->withToken($this->token)->deleteJson(messageUrl())->assertNoContent();

    $message = ReviewDiscussionMessage::sole();
    expect($message->discord_deleted_at->toDateTimeString())->toBe('2026-12-18 07:00:00')
        ->and($message->content)->toBe('Example discussion message');
});

it('keeps the original deletion time when Discord reports a deletion twice', function () {
    activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();
    $this->travelTo('2026-12-18 07:00:00');
    $this->withToken($this->token)->deleteJson(messageUrl())->assertNoContent();
    $this->travelTo('2026-12-18 08:00:00');

    $this->withToken($this->token)->deleteJson(messageUrl())->assertNoContent();

    expect(ReviewDiscussionMessage::sole()->discord_deleted_at->toDateTimeString())->toBe('2026-12-18 07:00:00');
});

it('returns not found when deleting a message from an unregistered thread', function () {
    $this->withToken($this->token)
        ->deleteJson('http://api.localhost/v3/discord/review-discussions/999999999999999999/messages/'.MESSAGE_ID)
        ->assertNotFound();
});

it('rejects an embeds payload larger than 64 KiB', function () {
    activeReviewDiscussion();

    $this->withToken($this->token)
        ->putJson(messageUrl(), messagePayload(['embeds' => [['description' => str_repeat('a', 65536)]]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['embeds' => 'The embeds payload is too large.']);

    expect(ReviewDiscussionMessage::count())->toBe(0);
});

it('keeps the latest message time when an older message arrives late', function () {
    $discussion = activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload(['created_at' => '2026-12-18T05:00:00Z']))->assertOk();

    $this->withToken($this->token)
        ->putJson(messageUrl('200000000000000002'), messagePayload(['created_at' => '2026-12-18T04:00:00Z']))
        ->assertOk();

    expect($discussion->refresh()->last_message_at->toIso8601String())->toBe('2026-12-18T05:00:00+00:00')
        ->and(ReviewDiscussionMessage::count())->toBe(2);
});

it('does not resurrect content when an edit arrives after deletion', function () {
    activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();
    $this->withToken($this->token)->deleteJson(messageUrl())->assertNoContent();

    $this->withToken($this->token)->putJson(messageUrl(), messagePayload([
        'content' => 'Late edit',
        'edited_at' => '2026-12-18T05:00:00Z',
    ]))->assertOk();

    $message = ReviewDiscussionMessage::sole();

    expect($message->isDeleted())->toBeTrue()
        ->and($message->content)->toBe('Example discussion message');
});

it('treats deleting an unknown message as a no-op', function () {
    activeReviewDiscussion();

    $this->withToken($this->token)->deleteJson(messageUrl('999999999999999999'))->assertNoContent();

    expect(ReviewDiscussionMessage::count())->toBe(0);
});

it('rejects a message that already belongs to a different discussion', function () {
    activeReviewDiscussion();
    $otherDiscussion = ReviewDiscussion::factory()->forDiscussable(
        BuilderRankApplication::factory()->for(Account::factory())->create(),
    )->create();
    ReviewDiscussionMessage::factory()->create([
        'review_discussion_id' => $otherDiscussion->id,
        'external_message_id' => MESSAGE_ID,
    ]);

    $this->withToken($this->token)->putJson(messageUrl(), messagePayload(['content' => 'Hijacked']))->assertConflict();

    expect(ReviewDiscussionMessage::sole()->review_discussion_id)->toBe($otherDiscussion->id)
        ->and(ReviewDiscussionMessage::sole()->content)->not->toBe('Hijacked');
});

it('archives and unarchives a thread without touching its messages', function () {
    $discussion = activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();
    $threadUrl = 'http://api.localhost/v3/discord/review-discussions/'.THREAD_ID;
    $threadPayload = ['guild_id' => REVIEW_API_GUILD_ID, 'parent_channel_id' => CHANNEL_ID];

    $this->withToken($this->token)->putJson($threadUrl, [...$threadPayload, 'status' => 'archived'])->assertOk();
    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ARCHIVED);

    $this->withToken($this->token)->putJson($threadUrl, [...$threadPayload, 'status' => 'active'])->assertOk();
    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ACTIVE);
    expect(ReviewDiscussionMessage::count())->toBe(1);
});

it('keeps website data when the Discord thread is deleted', function () {
    $discussion = activeReviewDiscussion();
    $this->withToken($this->token)->putJson(messageUrl(), messagePayload())->assertOk();

    $this->withToken($this->token)
        ->putJson('http://api.localhost/v3/discord/review-discussions/'.THREAD_ID, [
            'guild_id' => REVIEW_API_GUILD_ID,
            'parent_channel_id' => CHANNEL_ID,
            'status' => 'deleted',
        ])
        ->assertOk();

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::DELETED)
        ->and(ReviewDiscussionMessage::count())->toBe(1);
});

it('prevents restoring a deleted discussion', function () {
    $discussion = activeReviewDiscussion();
    $discussion->update(['status' => ReviewDiscussionStatus::DELETED]);

    $this->withToken($this->token)
        ->putJson('http://api.localhost/v3/discord/review-discussions/'.THREAD_ID, [
            'guild_id' => REVIEW_API_GUILD_ID,
            'parent_channel_id' => CHANNEL_ID,
            'status' => 'active',
        ])
        ->assertConflict();

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::DELETED);
});

it('rejects an unknown thread status', function () {
    $discussion = activeReviewDiscussion();

    $this->withToken($this->token)
        ->putJson('http://api.localhost/v3/discord/review-discussions/'.THREAD_ID, [
            'guild_id' => REVIEW_API_GUILD_ID,
            'parent_channel_id' => CHANNEL_ID,
            'status' => 'locked',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status' => 'The selected status is invalid.']);

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ACTIVE);
});
