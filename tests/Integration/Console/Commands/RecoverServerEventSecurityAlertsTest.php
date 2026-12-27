<?php

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\MinecraftStats\Jobs\IncrementPlayerStatsBatchJob;
use App\Domains\SecurityAlerts\Jobs\ProcessSecurityAlertJob;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\SecurityAlert;
use App\Models\ServerToken;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Queue;

/**
 * @return array<string, mixed>
 */
function lostSecurityAlertRequest(): array
{
    return [
        'event_id' => '1c2d3e4f-5a6b-4c7d-8e9f-0a1b2c3d4e5f',
        'type' => 'inventory.invalid_item',
        'detector' => 'watchdog.invalid_item',
        'severity' => 'medium',
        'occurred_at' => '2026-12-02T11:59:00Z',
        'title' => 'Invalid item detected',
        'description' => 'A disallowed item was found in the player inventory.',
        'deduplication_key' => 'invalid-item:player-123',
        'evidence' => ['findings' => [['rule_identifier' => 'item.invalid', 'amount' => 1.5]]],
        'player' => ['uuid' => '123e4567-e89b-12d3-a456-426614174000', 'name' => 'ExamplePlayer'],
    ];
}

function handleRecoveredSecurityAlertJob(ProcessSecurityAlertJob $job): void
{
    $job->handle(app(ServerEventIdempotency::class), app(SecurityAlertService::class));
}

it('re-dispatches an alert whose job was lost and stores it exactly once', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([ProcessSecurityAlertJob::class]);
    $serverToken = ServerToken::factory()->create();
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/security-alerts', lostSecurityAlertRequest())
        ->assertAccepted();
    $this->travelTo('2026-12-02 12:05:00');

    $this->artisan('server-events:recover-security-alerts')->assertSuccessful();

    Queue::assertPushed(ProcessSecurityAlertJob::class, 2);
    $recoveredJob = Queue::pushed(ProcessSecurityAlertJob::class)->last();
    expect($recoveredJob->serverId)->toBe($serverToken->server_id);
    expect($recoveredJob->eventId)->toBe('1c2d3e4f-5a6b-4c7d-8e9f-0a1b2c3d4e5f');
    expect($recoveredJob->payload)->toEqual(Arr::except(lostSecurityAlertRequest(), 'event_id'));

    handleRecoveredSecurityAlertJob($recoveredJob);
    handleRecoveredSecurityAlertJob(Queue::pushed(ProcessSecurityAlertJob::class)->first());

    $this->assertDatabaseCount(SecurityAlert::class, 1);
    expect(SecurityAlert::query()->sole()->occurrence_count)->toBe(1);
    $this->withServerToken($serverToken)
        ->postJson('http://api.localhost/v3/server/ingest/security-alerts', lostSecurityAlertRequest())
        ->assertOk()
        ->assertHeader('X-Server-Event-Replayed', 'true');
});

it('does not re-dispatch an alert idle for less than five minutes', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([ProcessSecurityAlertJob::class]);
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/security-alerts', lostSecurityAlertRequest())
        ->assertAccepted();
    $this->travelTo('2026-12-02 12:04:59');

    $this->artisan('server-events:recover-security-alerts')->assertSuccessful();

    Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
});

it('does not re-dispatch an alert that was already processed', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([ProcessSecurityAlertJob::class]);
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/ingest/security-alerts', lostSecurityAlertRequest())
        ->assertAccepted();
    handleRecoveredSecurityAlertJob(Queue::pushed(ProcessSecurityAlertJob::class)->sole());
    $this->travelTo('2026-12-02 13:00:00');

    $this->artisan('server-events:recover-security-alerts')->assertSuccessful();

    Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
});

it('does not recover stale reservations of other server event types', function () {
    $this->travelTo('2026-12-02 12:00:00');
    Queue::fake([ProcessSecurityAlertJob::class, IncrementPlayerStatsBatchJob::class]);
    app(ServerEventIdempotency::class)->reserve(
        ServerToken::factory()->create()->server_id,
        'minecraft.player_stats',
        '1c2d3e4f-5a6b-4c7d-8e9f-0a1b2c3d4e5f',
        ['players' => []],
    );
    $this->travelTo('2026-12-02 13:00:00');

    $this->artisan('server-events:recover-security-alerts')->assertSuccessful();

    Queue::assertNothingPushed();
});
