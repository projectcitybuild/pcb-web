<?php

use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use Database\Seeders\ReviewDiscussionSeeder;

it('seeds one review discussion per builder rank application once', function () {
    $pending = BuilderRankApplication::factory()->for(Account::factory())->create();
    $approved = BuilderRankApplication::factory()->for(Account::factory())->approved()->create();

    $seeder = new ReviewDiscussionSeeder;
    $seeder->run();
    $seeder->run();

    expect(ReviewDiscussion::count())->toBe(2)
        ->and($pending->reviewDiscussions()->sole()->status)->toBe(ReviewDiscussionStatus::ACTIVE)
        ->and($approved->reviewDiscussions()->sole()->status)->toBe(ReviewDiscussionStatus::ARCHIVED);
});

it('seeds chronological messages starting with the applicant build description', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    (new ReviewDiscussionSeeder)->run();

    $discussion = $application->reviewDiscussions()->sole();
    $messages = $discussion->messages()->get();
    $applicantMessage = $messages->first();

    expect($messages->count())->toBeBetween(3, 6)
        ->and($applicantMessage->content)->toBe($application->build_description)
        ->and($applicantMessage->author_account_id)->toBe($application->account_id)
        ->and($discussion->last_message_at->eq($messages->last()->discord_created_at))->toBeTrue();
});
