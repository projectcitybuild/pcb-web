<?php

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Data\PlayerStatIncrement;
use App\Domains\MinecraftStats\Jobs\IncrementPlayerStatsBatchJob;
use App\Domains\SecurityAlerts\Jobs\ProcessSecurityAlertJob;
use App\Models\MinecraftPlayer;
use App\Models\ServerToken;
use Illuminate\Support\Facades\Queue;

/**
 * @return array{event_id: string, event_type: string, payload: array{players: array<string, array<string, int>>}}
 */
function lostStatsEnvelope(MinecraftPlayer $player): array
{
    return [
        'event_id' => '9e8d7c6b-5a49-4382-a716-1f2e3d4c5b6a',
        'event_type' => 'minecraft.player_stats',
        'payload' => ['players' => [$player->uuid => ['deaths' => 2]]],
    ];
}

it('re-dispatches a stats event whose job was lost and applies it exactly once', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([IncrementPlayerStatsBatchJob::class]);
    $player = MinecraftPlayer::factory()->create(['deaths' => 10]);
    $serverToken = ServerToken::factory()->create();
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/player-stats', lostStatsEnvelope($player))
        ->assertOk();
    $this->travelTo('2026-12-02 12:05:00');

    $this->artisan('server-events:recover-stats')->assertSuccessful();

    Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 2);
    $recoveredJob = Queue::pushed(IncrementPlayerStatsBatchJob::class)->last();
    expect($recoveredJob->serverId)->toBe($serverToken->server_id);
    expect($recoveredJob->eventId)->toBe('9e8d7c6b-5a49-4382-a716-1f2e3d4c5b6a');
    expect($recoveredJob->increments)->toEqual([$player->uuid => new PlayerStatIncrement(deaths: 2)]);

    $recoveredJob->handle(app(ServerEventIdempotency::class));
    Queue::pushed(IncrementPlayerStatsBatchJob::class)->first()->handle(app(ServerEventIdempotency::class));

    expect($player->refresh()->deaths)->toBe(12);
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/player-stats', lostStatsEnvelope($player))
        ->assertOk()
        ->assertHeader('X-Server-Event-Replayed', 'true');
});

it('does not re-dispatch a stats event idle for less than five minutes', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([IncrementPlayerStatsBatchJob::class]);
    $player = MinecraftPlayer::factory()->create();
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/player-stats', lostStatsEnvelope($player))
        ->assertOk();
    $this->travelTo('2026-12-02 12:04:59');

    $this->artisan('server-events:recover-stats')->assertSuccessful();

    Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 1);
});

it('does not re-dispatch a stats event again until its claim is five minutes old', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([IncrementPlayerStatsBatchJob::class]);
    $player = MinecraftPlayer::factory()->create();
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/player-stats', lostStatsEnvelope($player))
        ->assertOk();
    $this->travelTo('2026-12-02 12:05:00');
    $this->artisan('server-events:recover-stats')->assertSuccessful();

    $this->travelTo('2026-12-02 12:09:59');
    $this->artisan('server-events:recover-stats')->assertSuccessful();

    Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 2);
});

it('does not re-dispatch a stats event that was already processed', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([IncrementPlayerStatsBatchJob::class]);
    $player = MinecraftPlayer::factory()->create();
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/player-stats', lostStatsEnvelope($player))
        ->assertOk();
    Queue::pushed(IncrementPlayerStatsBatchJob::class)->sole()->handle(app(ServerEventIdempotency::class));
    $this->travelTo('2026-12-02 13:00:00');

    $this->artisan('server-events:recover-stats')->assertSuccessful();

    Queue::assertPushed(IncrementPlayerStatsBatchJob::class, 1);
});

it('does not recover stale reservations of other server event types', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([IncrementPlayerStatsBatchJob::class, ProcessSecurityAlertJob::class]);
    app(ServerEventIdempotency::class)->reserve(
        ServerToken::factory()->create()->server_id,
        'minecraft.security_alert',
        '9e8d7c6b-5a49-4382-a716-1f2e3d4c5b6a',
        ['title' => 'Unrelated'],
    );
    $this->travelTo('2026-12-02 13:00:00');

    $this->artisan('server-events:recover-stats')->assertSuccessful();

    Queue::assertNothingPushed();
});
