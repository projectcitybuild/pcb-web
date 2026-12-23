<?php

use App\Domains\MinecraftBuilderRankApplications\Data\BuilderRank;
use App\Domains\MinecraftBuilderRankApplications\UseCases\CreateBuildRankApplication;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\ReviewDiscussionMessage;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;

it('returns the same discussion when created twice for a subject and purpose', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $service = app(ReviewDiscussionService::class);

    $first = $service->findOrCreate($application);
    $second = $service->findOrCreate($application);

    expect($second->id)->toBe($first->id)
        ->and($first->status)->toBe(ReviewDiscussionStatus::CREATING)
        ->and(ReviewDiscussion::count())->toBe(1);
});

it('creates the discussion in the creating state when a build rank application is submitted', function () {
    Notification::fake();

    $application = app(CreateBuildRankApplication::class)->execute(
        account: Account::factory()->create(),
        minecraftAlias: 'Builder',
        currentBuilderRank: BuilderRank::BUILDER,
        buildLocation: 'Spawn',
        buildDescription: 'A tower',
        additionalNotes: null,
    );

    $discussion = $application->reviewDiscussions()->sole();

    expect($discussion->purpose)->toBe(ReviewDiscussion::PURPOSE_REVIEW)
        ->and($discussion->status)->toBe(ReviewDiscussionStatus::CREATING)
        ->and($discussion->external_thread_id)->toBeNull();
});

it('links discussions to their reviewable entity through the morph relation', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->create();

    expect($application->reviewDiscussions()->sole()->is($discussion))->toBeTrue()
        ->and($discussion->discussable->is($application))->toBeTrue();
});

it('rejects a second discussion for the same subject and purpose', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    ReviewDiscussion::factory()->forDiscussable($application)->create();

    ReviewDiscussion::factory()->forDiscussable($application)->create();
})->throws(QueryException::class);

it('rejects duplicate external thread IDs for the same provider', function () {
    ReviewDiscussion::factory()->active('100000000000000009')->create();

    ReviewDiscussion::factory()->active('100000000000000009')->create();
})->throws(QueryException::class);

it('rejects duplicate external message IDs', function () {
    $discussion = ReviewDiscussion::factory()->create();
    ReviewDiscussionMessage::factory()->create(['review_discussion_id' => $discussion->id, 'external_message_id' => '1']);

    ReviewDiscussionMessage::factory()->create(['review_discussion_id' => $discussion->id, 'external_message_id' => '1']);
})->throws(QueryException::class);

it('orders messages chronologically and keeps deleted messages as tombstones', function () {
    $discussion = ReviewDiscussion::factory()->create();
    $later = ReviewDiscussionMessage::factory()->create([
        'review_discussion_id' => $discussion->id,
        'discord_created_at' => now()->addMinute(),
    ]);
    $earlier = ReviewDiscussionMessage::factory()->deleted()->create([
        'review_discussion_id' => $discussion->id,
        'discord_created_at' => now()->subMinute(),
    ]);

    $messages = $discussion->messages()->get();

    expect($messages->pluck('id')->all())->toBe([$earlier->id, $later->id])
        ->and($messages->first()->isDeleted())->toBeTrue();
});

it('prevents deleting a discussion that still has messages', function () {
    $discussion = ReviewDiscussion::factory()->create();
    ReviewDiscussionMessage::factory()->create(['review_discussion_id' => $discussion->id]);

    $discussion->delete();
})->throws(QueryException::class);
