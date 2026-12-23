<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftEventBus\Events\PlayerMailReceived;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Data\PlayerMailBroadcastStatus;
use App\Domains\MinecraftPlayerMail\Jobs\DistributePlayerMailJob;
use App\Domains\MinecraftPlayers\Events\PlayerCreatedEvent;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use App\Models\PlayerMailBroadcast;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;

function distributedAnnouncementMail(): PlayerMail
{
    return PlayerMail::factory()->create([
        'sender_player_id' => null,
        'sender_name' => 'Project City Build',
        'category' => MailCategory::ANNOUNCEMENT,
    ]);
}

it('distributes announcements in resumable batches without duplicating recipients', function () {
    $this->travelTo('2026-11-23 12:00:00');
    Event::fake([PlayerCreatedEvent::class]);
    $players = MinecraftPlayer::factory()->count(501)->create();
    $latePlayer = MinecraftPlayer::factory()->create();
    $mail = distributedAnnouncementMail();
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => $mail->id,
        'max_player_id' => $players->last()->id,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();

    $broadcast->refresh();
    expect($broadcast->status)->toBe(PlayerMailBroadcastStatus::PROCESSING)
        ->and($broadcast->started_at->toDateTimeString())->toBe('2026-11-23 12:00:00')
        ->and($broadcast->recipients_count)->toBe(500)
        ->and($broadcast->last_player_id)->toBe($players[499]->id);
    $this->assertDatabaseCount('minecraft_player_mail_recipients', 500);
    Queue::assertPushed(
        DistributePlayerMailJob::class,
        fn (DistributePlayerMailJob $job): bool => $job->broadcastId === $broadcast->id
            && $job->expectedLastPlayerId === $players[499]->id,
    );

    $this->travelTo('2026-11-23 12:01:00');
    (new DistributePlayerMailJob($broadcast->id, $players[499]->id))->handle();
    (new DistributePlayerMailJob($broadcast->id, $players->last()->id))->handle();

    $broadcast->refresh();
    expect($broadcast->status)->toBe(PlayerMailBroadcastStatus::COMPLETED)
        ->and($broadcast->started_at->toDateTimeString())->toBe('2026-11-23 12:00:00')
        ->and($broadcast->completed_at->toDateTimeString())->toBe('2026-11-23 12:01:00')
        ->and($broadcast->recipients_count)->toBe(501);
    $this->assertDatabaseCount('minecraft_player_mail_recipients', 501);
    $this->assertDatabaseMissing('minecraft_player_mail_recipients', [
        'mail_id' => $mail->id,
        'player_id' => $latePlayer->id,
    ]);
});

it('ignores a stale job whose cursor no longer matches the broadcast', function () {
    $players = MinecraftPlayer::factory()->count(2)->create();
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => distributedAnnouncementMail()->id,
        'status' => PlayerMailBroadcastStatus::PROCESSING,
        'max_player_id' => $players->last()->id,
        'last_player_id' => $players->first()->id,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();

    $this->assertDatabaseCount('minecraft_player_mail_recipients', 0);
    expect($broadcast->fresh()->last_player_id)->toBe($players->first()->id);
    Queue::assertNothingPushed();
});

it('does nothing for a broadcast that has already finished', function (PlayerMailBroadcastStatus $status) {
    $player = MinecraftPlayer::factory()->create();
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => distributedAnnouncementMail()->id,
        'status' => $status,
        'max_player_id' => $player->id,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();

    $this->assertDatabaseCount('minecraft_player_mail_recipients', 0);
    expect($broadcast->fresh()->status)->toBe($status);
    Queue::assertNothingPushed();
})->with([
    'completed' => PlayerMailBroadcastStatus::COMPLETED,
    'failed' => PlayerMailBroadcastStatus::FAILED,
]);

it('completes immediately when there are no players to receive the broadcast', function () {
    $this->travelTo('2026-11-23 12:00:00');
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => distributedAnnouncementMail()->id,
        'max_player_id' => 0,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();

    $broadcast->refresh();
    expect($broadcast->status)->toBe(PlayerMailBroadcastStatus::COMPLETED)
        ->and($broadcast->started_at->toDateTimeString())->toBe('2026-11-23 12:00:00')
        ->and($broadcast->completed_at->toDateTimeString())->toBe('2026-11-23 12:00:00')
        ->and($broadcast->recipients_count)->toBe(0);
    Queue::assertNothingPushed();
});

it('only counts recipients that did not already have the mail', function () {
    $players = MinecraftPlayer::factory()->count(2)->create();
    $mail = distributedAnnouncementMail();
    PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $players->first()->id,
    ]);
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => $mail->id,
        'max_player_id' => $players->last()->id,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();

    expect($broadcast->fresh()->recipients_count)->toBe(1);
    $this->assertDatabaseCount('minecraft_player_mail_recipients', 2);
});

it('marks an unfinished broadcast as failed when the job fails', function (PlayerMailBroadcastStatus $status) {
    $broadcast = PlayerMailBroadcast::factory()->create(['status' => $status]);

    (new DistributePlayerMailJob($broadcast->id, 0))->failed(new RuntimeException('Database unavailable'));

    expect($broadcast->fresh()->status)->toBe(PlayerMailBroadcastStatus::FAILED);
})->with([
    'queued' => PlayerMailBroadcastStatus::QUEUED,
    'processing' => PlayerMailBroadcastStatus::PROCESSING,
]);

it('does not mark a completed broadcast as failed when a late job fails', function () {
    $broadcast = PlayerMailBroadcast::factory()->create(['status' => PlayerMailBroadcastStatus::COMPLETED]);

    (new DistributePlayerMailJob($broadcast->id, 0))->failed(new RuntimeException('Database unavailable'));

    expect($broadcast->fresh()->status)->toBe(PlayerMailBroadcastStatus::COMPLETED);
});

it('queues each broadcast cursor only once until the job runs', function () {
    Queue::fake([DistributePlayerMailJob::class]);

    DistributePlayerMailJob::dispatch(7, 0);
    DistributePlayerMailJob::dispatch(7, 0);
    DistributePlayerMailJob::dispatch(7, 500);

    Queue::assertPushed(DistributePlayerMailJob::class, 2);
});

it('dispatches onto the bulk queue', function () {
    Queue::fake([DistributePlayerMailJob::class]);

    DistributePlayerMailJob::dispatch(1, 0);

    Queue::assertPushedOn(JobQueue::BULK->value, DistributePlayerMailJob::class);
});

it('tells the game servers which players of each batch received the announcement', function () {
    Event::fake([PlayerCreatedEvent::class, PlayerMailReceived::class]);
    $players = MinecraftPlayer::factory()->count(501)->create();
    $broadcast = PlayerMailBroadcast::factory()->create([
        'mail_id' => distributedAnnouncementMail()->id,
        'max_player_id' => $players->last()->id,
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new DistributePlayerMailJob($broadcast->id, 0))->handle();
    (new DistributePlayerMailJob($broadcast->id, $players[499]->id))->handle();

    Event::assertDispatchedTimes(PlayerMailReceived::class, 2);
    Event::assertDispatched(
        PlayerMailReceived::class,
        fn (PlayerMailReceived $event): bool => $event->playerIds === $players->take(500)->pluck('id')->all()
            && $event->category === MailCategory::ANNOUNCEMENT
            && $event->senderName === 'Project City Build',
    );
    Event::assertDispatched(
        PlayerMailReceived::class,
        fn (PlayerMailReceived $event): bool => $event->playerIds === [$players->last()->id],
    );
});
