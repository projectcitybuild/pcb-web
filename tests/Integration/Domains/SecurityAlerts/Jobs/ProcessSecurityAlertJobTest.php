<?php

use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\SecurityAlerts\Data\SecurityAlertData;
use App\Domains\SecurityAlerts\Jobs\ProcessSecurityAlertJob;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertCreatedNotification;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\SecurityAlert;
use App\Models\ServerToken;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;

const SECURITY_ALERT_JOB_EVENT_ID = '6a7b8c9d-0e1f-4a2b-8c3d-4e5f6a7b8c9d';

/**
 * @return array<string, mixed>
 */
function securityAlertJobPayload(array $overrides = []): array
{
    return array_replace([
        'type' => 'inventory.invalid_item',
        'detector' => 'watchdog.invalid_item',
        'severity' => 'high',
        'occurred_at' => '2026-12-02T16:30:00Z',
        'title' => 'Invalid item detected',
        'description' => 'A disallowed item was found in the player inventory.',
        'deduplication_key' => 'invalid-item:player-123',
        'evidence' => ['findings' => []],
    ], $overrides);
}

function reservedSecurityAlertJob(int $serverId, array $payload): ProcessSecurityAlertJob
{
    app(ServerEventIdempotency::class)->reserve($serverId, SecurityAlertService::EVENT_TYPE, SECURITY_ALERT_JOB_EVENT_ID, $payload);

    return new ProcessSecurityAlertJob($serverId, SECURITY_ALERT_JOB_EVENT_ID, $payload);
}

function handleSecurityAlertJob(ProcessSecurityAlertJob $job, ?SecurityAlertService $service = null): void
{
    $job->handle(app(ServerEventIdempotency::class), $service ?? app(SecurityAlertService::class));
}

it('creates the alert and completes the reservation with the alert ID', function () {
    $serverId = ServerToken::factory()->create()->server_id;
    $job = reservedSecurityAlertJob($serverId, securityAlertJobPayload());

    handleSecurityAlertJob($job);

    $alert = SecurityAlert::query()->sole();
    expect($alert->event_id)->toBe(SECURITY_ALERT_JOB_EVENT_ID);
    expect($alert->title)->toBe('Invalid item detected');
    $this->assertDatabaseHas('event_receipts', [
        'server_id' => $serverId,
        'event_id' => SECURITY_ALERT_JOB_EVENT_ID,
        'processing_payload' => null,
        'response_status' => 200,
        'response_body' => json_encode(['status' => 'ingested', 'alert_id' => $alert->id]),
    ]);
});

it('creates one alert and sends one notification when delivered twice', function () {
    Notification::fake();
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    $job = reservedSecurityAlertJob(ServerToken::factory()->create()->server_id, securityAlertJobPayload());

    handleSecurityAlertJob($job);
    handleSecurityAlertJob($job);

    $alert = SecurityAlert::query()->sole();
    expect($alert->occurrence_count)->toBe(1);
    Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
});

it('records the grouped alert ID when the event joins an open alert', function () {
    $serverId = ServerToken::factory()->create()->server_id;
    $openAlert = app(SecurityAlertService::class)->createOrGroup(
        SecurityAlertData::fromPayload('f0e1d2c3-b4a5-4697-8879-6a5b4c3d2e1f', securityAlertJobPayload()),
    );
    $job = reservedSecurityAlertJob($serverId, securityAlertJobPayload(['occurred_at' => '2026-12-02T17:00:00Z']));

    handleSecurityAlertJob($job);

    expect($openAlert->refresh()->occurrence_count)->toBe(2);
    $this->assertDatabaseHas('event_receipts', [
        'event_id' => SECURITY_ALERT_JOB_EVENT_ID,
        'response_body' => json_encode(['status' => 'ingested', 'alert_id' => $openAlert->id]),
    ]);
});

it('rolls back a failed attempt and keeps the reservation for the next retry', function () {
    $serverId = ServerToken::factory()->create()->server_id;
    $job = reservedSecurityAlertJob($serverId, securityAlertJobPayload());
    $failingService = Mockery::mock(SecurityAlertService::class);
    $failingService->shouldReceive('createOrGroup')->once()->andThrow(new RuntimeException('Transient storage error.'));

    expect(fn () => handleSecurityAlertJob($job, $failingService))
        ->toThrow(RuntimeException::class, 'Transient storage error.');

    $this->assertDatabaseCount(SecurityAlert::class, 0);
    $this->assertDatabaseHas('event_receipts', ['event_id' => SECURITY_ALERT_JOB_EVENT_ID, 'response_body' => null]);

    handleSecurityAlertJob($job);

    $this->assertDatabaseCount(SecurityAlert::class, 1);
    $this->assertDatabaseHas('event_receipts', ['event_id' => SECURITY_ALERT_JOB_EVENT_ID, 'response_status' => 200]);
});

it('throws a 409 without creating an alert when the job payload differs from the reservation', function () {
    $serverId = ServerToken::factory()->create()->server_id;
    reservedSecurityAlertJob($serverId, securityAlertJobPayload());
    $tamperedJob = new ProcessSecurityAlertJob($serverId, SECURITY_ALERT_JOB_EVENT_ID, securityAlertJobPayload(['title' => 'Changed']));

    expect(fn () => handleSecurityAlertJob($tamperedJob))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(409));

    $this->assertDatabaseCount(SecurityAlert::class, 0);
});

it('logs an error identifying the event when its retries are exhausted', function () {
    Log::spy();
    $exception = new RuntimeException('Permanent failure.');
    $job = new ProcessSecurityAlertJob(42, SECURITY_ALERT_JOB_EVENT_ID, securityAlertJobPayload());

    $job->failed($exception);

    Log::shouldHaveReceived('error')->once()->with('Security alert ingestion job exhausted its retries.', [
        'server_id' => 42,
        'event_id' => SECURITY_ALERT_JOB_EVENT_ID,
        'exception' => $exception,
    ]);
});
