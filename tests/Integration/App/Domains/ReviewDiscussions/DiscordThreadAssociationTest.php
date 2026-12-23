<?php

use App\Core\Data\NotificationChannel;
use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Core\Domains\Discord\DiscordWebhook;
use App\Domains\MinecraftBuilderRankApplications\Data\BuilderRank;
use App\Domains\MinecraftBuilderRankApplications\Notifications\BuilderRankAppSubmittedNotification;
use App\Domains\MinecraftBuilderRankApplications\UseCases\CreateBuildRankApplication;
use App\Domains\ReviewDiscussions\Data\ReviewDiscussionStatus;
use App\Domains\ReviewDiscussions\Jobs\AssociateDiscordThread;
use App\Domains\ReviewDiscussions\Services\ReviewDiscussionService;
use App\Domains\StaffApplications\Data\PcbService;
use App\Domains\StaffApplications\Data\StaffApplicationSubmission;
use App\Domains\StaffApplications\Data\StaffTeam;
use App\Domains\StaffApplications\UseCases\CreateStaffApplication;
use App\Models\Account;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use Illuminate\Http\Client\Request;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

const FORUM_WEBHOOK_URL = 'https://discord.example.test/webhooks/forum';
const GUILD_ID = '100000000000000000';
const FORUM_CHANNEL_ID = '100000000000000002';

beforeEach(function () {
    config([
        'discord.webhook_architect_forum_channel' => FORUM_WEBHOOK_URL,
        'discord.architect_forum_channel_id' => FORUM_CHANNEL_ID,
        'services.discord.guild_id' => GUILD_ID,
    ]);
});

it('sends wait as a query parameter and returns the created message IDs', function () {
    Http::fake([FORUM_WEBHOOK_URL.'*' => Http::response(['id' => '300000000000000003', 'channel_id' => '300000000000000004'])]);

    $response = app(DiscordWebhook::class)->send(FORUM_WEBHOOK_URL, new DiscordMessage(content: 'Hello'), wait: true);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'wait=true')
        && ! array_key_exists('wait', $request->data()));
    expect($response->messageId)->toBe('300000000000000003')
        ->and($response->channelId)->toBe('300000000000000004');
});

it('links the review discussion to the Discord thread when a build rank application is submitted', function () {
    Http::fake([FORUM_WEBHOOK_URL.'*' => Http::response(['id' => '300000000000000003', 'channel_id' => '300000000000000004'])]);

    $application = app(CreateBuildRankApplication::class)->execute(
        account: Account::factory()->create(),
        minecraftAlias: 'Builder',
        currentBuilderRank: BuilderRank::BUILDER,
        buildLocation: 'Spawn',
        buildDescription: 'A tower',
        additionalNotes: null,
    );

    $discussion = $application->reviewDiscussions()->sole();

    expect($discussion->status)->toBe(ReviewDiscussionStatus::ACTIVE)
        ->and($discussion->external_thread_id)->toBe('300000000000000004')
        ->and($discussion->external_starter_message_id)->toBe('300000000000000003')
        ->and($discussion->external_channel_id)->toBe(FORUM_CHANNEL_ID)
        ->and($discussion->external_guild_id)->toBe(GUILD_ID);
});

it('queues a retry instead of losing the Discord thread when linking fails', function () {
    Queue::fake([AssociateDiscordThread::class]);
    $threadId = '300000000000000004';
    $otherApplication = BuilderRankApplication::factory()->for(Account::factory())->create();
    ReviewDiscussion::factory()->forDiscussable($otherApplication)->active($threadId)->create();
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    Event::dispatch(new NotificationSent(
        $application,
        new BuilderRankAppSubmittedNotification($application),
        NotificationChannel::DISCORD->value,
        new DiscordWebhookResponse(messageId: '300000000000000003', channelId: $threadId),
    ));

    Queue::assertPushed(AssociateDiscordThread::class, fn (AssociateDiscordThread $job) => $job->response->channelId === $threadId);
    expect($application->reviewDiscussions()->sole()->status)->toBe(ReviewDiscussionStatus::CREATING);
});

it('links the thread when the queued retry runs', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->create();

    (new AssociateDiscordThread(
        reviewDiscussionId: $discussion->id,
        guildId: GUILD_ID,
        parentChannelId: FORUM_CHANNEL_ID,
        response: new DiscordWebhookResponse(messageId: '300000000000000003', channelId: '300000000000000004'),
    ))->handle(app(ReviewDiscussionService::class));

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ACTIVE)
        ->and($discussion->external_thread_id)->toBe('300000000000000004');
});

it('marks the discussion failed when Discord returns no created message', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();

    Event::dispatch(new NotificationSent(
        $application,
        new BuilderRankAppSubmittedNotification($application),
        NotificationChannel::DISCORD->value,
        null,
    ));

    expect($application->reviewDiscussions()->sole()->status)->toBe(ReviewDiscussionStatus::FAILED);
});

it('marks a discussion failed when its Discord thread was never created', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $discussion = app(ReviewDiscussionService::class)->findOrCreate($application);

    (new BuilderRankAppSubmittedNotification($application))->failed(new RuntimeException('Discord is unavailable'));

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::FAILED);
});

it('keeps a linked discussion active when a later channel of the notification fails', function () {
    $application = BuilderRankApplication::factory()->for(Account::factory())->create();
    $discussion = ReviewDiscussion::factory()->forDiscussable($application)->active()->create();

    (new BuilderRankAppSubmittedNotification($application))->failed(new RuntimeException('Mail is unavailable'));

    expect($discussion->refresh()->status)->toBe(ReviewDiscussionStatus::ACTIVE);
});

it('links the review discussion to a thread in the staff forum when a staff application is submitted', function () {
    $staffForumWebhook = 'https://discord.example.test/webhooks/staff-forum';
    $staffForumChannelId = '100000000000000005';
    config([
        'discord.webhook_staff_application_forum_channel' => $staffForumWebhook,
        'discord.staff_application_forum_channel_id' => $staffForumChannelId,
    ]);
    Http::fake([$staffForumWebhook.'*' => Http::response(['id' => '300000000000000013', 'channel_id' => '300000000000000014'])]);

    $application = app(CreateStaffApplication::class)->execute(
        Account::factory()->create(),
        new StaffApplicationSubmission(
            minecraftAlias: 'Applicant',
            discordUsername: 'applicant',
            realName: 'Alex Smith',
            age: 19,
            pronouns: 'They/Them',
            servicesUsed: [PcbService::MINECRAFT],
            country: 'Australia',
            timezone: '+10:00 (Australia (eastern))',
            hasBeenBanned: false,
            banExplanation: null,
            recommendedBy: 'A staff member',
            team: StaffTeam::EVENTS,
            motivation: 'Running events',
            additionalInformation: 'None',
            otherServerPositions: 'None',
        ),
    );

    $discussion = $application->reviewDiscussions()->sole();

    expect($discussion->status)->toBe(ReviewDiscussionStatus::ACTIVE)
        ->and($discussion->external_thread_id)->toBe('300000000000000014')
        ->and($discussion->external_channel_id)->toBe($staffForumChannelId)
        ->and($discussion->external_guild_id)->toBe(GUILD_ID);
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), $staffForumWebhook)
        && $request['thread_name'] === 'Applicant (Events)');
});
