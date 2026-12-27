<?php

use App\Core\Data\JobQueue;
use App\Domains\MinecraftServerEvents\Services\ServerEventIdempotency;
use App\Domains\SecurityAlerts\Jobs\ProcessSecurityAlertJob;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\SecurityAlert;
use App\Models\ServerToken;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

function securityAlertPayload(array $overrides = []): array
{
    return array_replace([
        'event_id' => '2b8c4e1a-6f3d-4a7b-9c5e-0d1f2a3b4c5d',
        'type' => 'inventory.invalid_item',
        'detector' => 'watchdog.invalid_item',
        'severity' => 'high',
        'occurred_at' => '2026-12-02T16:30:00Z',
        'title' => 'Invalid item detected',
        'description' => 'A disallowed item was found in the player inventory.',
        'deduplication_key' => 'invalid-item:player-123',
        'evidence' => [
            'findings' => [[
                'rule_identifier' => 'item.invalid',
                'item_metadata' => ['material' => 'example:illegal_item', 'amount' => 1],
                'location' => ['world' => 'survival', 'x' => 10, 'y' => 64, 'z' => -5],
            ]],
        ],
        'player' => [
            'uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'name' => 'ExamplePlayer',
        ],
    ], $overrides);
}

function postRawSecurityAlert(ServerToken $serverToken, string $body): TestResponse
{
    return test()->call('POST', 'http://api.localhost/v3/server/ingest/security-alerts', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer '.$serverToken->token,
    ], $body);
}

function processPushedSecurityAlertJob(): void
{
    Queue::pushed(ProcessSecurityAlertJob::class)
        ->sole()
        ->handle(app(ServerEventIdempotency::class), app(SecurityAlertService::class));
}

describe('authentication and validation', function () {
    it('returns 401 without a server token and reserves nothing', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);

        $this->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertUnauthorized();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('event_receipts', 0);
    });

    it('returns 422 for an invalid field without reserving the event', function (array $overrides, string $invalidField) {
        Queue::fake([ProcessSecurityAlertJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload($overrides))
            ->assertInvalid([$invalidField]);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('event_receipts', 0);
    })->with([
        'non-UUID event ID' => [['event_id' => 'not-a-uuid'], 'event_id'],
        'unknown severity' => [['severity' => 'urgent'], 'severity'],
        'non-UTC timestamp' => [['occurred_at' => '2026-12-02T16:30:00-05:00'], 'occurred_at'],
        'ten fractional digits' => [['occurred_at' => '2026-12-02T16:30:00.1234567890Z'], 'occurred_at'],
        'upper-case type' => [['type' => 'Inventory.Invalid'], 'type'],
        'invalid player UUID' => [['player' => ['uuid' => 'invalid']], 'player.uuid'],
        'evidence nested over five object levels' => [['evidence' => ['findings' => [], 'a' => ['b' => ['c' => ['d' => ['e' => 'too deep']]]]]], 'evidence'],
        'evidence nested over five list levels' => [['evidence' => ['findings' => [[[[['too deep']]]]]]], 'evidence'],
        'evidence as a list' => [['evidence' => [['rule_identifier' => 'item.invalid']]], 'evidence'],
        'evidence without findings' => [['evidence' => ['details' => 'none']], 'evidence.findings'],
        'player as a string' => [['player' => 'ExamplePlayer'], 'player'],
        'server-supplied server ID' => [['server_id' => 1], 'payload'],
    ]);

    it('returns 422 when the body is valid JSON but not an object', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);

        postRawSecurityAlert(ServerToken::factory()->create(), '[1, 2, 3]')
            ->assertInvalid(['payload' => 'The alert request must be a JSON object.']);

        Queue::assertNothingPushed();
    });

    it('returns 422 when the body is not valid JSON', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);

        postRawSecurityAlert(ServerToken::factory()->create(), '{"event_id":')
            ->assertInvalid(['payload' => 'The alert request must be valid JSON.']);

        Queue::assertNothingPushed();
    });

    it('accepts UTC timestamps with up to nine fractional digits', function (string $occurredAt) {
        Queue::fake([ProcessSecurityAlertJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload(['occurred_at' => $occurredAt]))
            ->assertAccepted();

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
    })->with([
        '2026-12-02T16:30:00Z',
        '2026-12-02T16:30:00+00:00',
        '2026-12-02T16:30:00.123Z',
        '2026-12-02T16:30:00.123456789Z',
    ]);

    it('accepts the mirrored PCBridge contract fixture', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $fixtureJson = file_get_contents(base_path('tests/Fixtures/security-alert-payload-contract.json'));

        postRawSecurityAlert(ServerToken::factory()->create(), $fixtureJson)
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted']);

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
    });

    it('accepts evidence of exactly 32 KiB and rejects one byte more', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $emptyEvidenceBytes = strlen('{"findings":[],"details":""}');
        $evidenceWithDetails = fn (int $length): array => ['findings' => [], 'details' => str_repeat('x', $length)];

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload([
                'evidence' => $evidenceWithDetails(32 * 1024 - $emptyEvidenceBytes),
            ]))
            ->assertAccepted();
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload([
                'event_id' => 'e4b7a6c1-0d2f-4e3a-8b9c-1a2b3c4d5e6f',
                'evidence' => $evidenceWithDetails(32 * 1024 - $emptyEvidenceBytes + 1),
            ]))
            ->assertInvalid(['evidence' => 'The evidence object must not exceed 32 kilobytes.']);

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
    });

    it('measures the evidence limit in UTF-8 bytes rather than characters', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $body = json_encode(
            securityAlertPayload(['evidence' => ['findings' => [], 'details' => str_repeat('界', 11_000)]]),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        postRawSecurityAlert(ServerToken::factory()->create(), $body)
            ->assertInvalid(['evidence' => 'The evidence object must not exceed 32 kilobytes.']);

        Queue::assertNothingPushed();
    });

    it('accepts a request body of exactly 48 KiB and rejects one byte more', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $serverToken = ServerToken::factory()->create();
        $body = json_encode(securityAlertPayload(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $bodyAtLimit = $body.str_repeat(' ', 48 * 1024 - strlen($body));

        postRawSecurityAlert($serverToken, $bodyAtLimit)->assertAccepted();
        postRawSecurityAlert($serverToken, $bodyAtLimit.' ')
            ->assertInvalid(['payload' => 'The alert request must not exceed 48 kilobytes.']);

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
    });
});

describe('dispatch', function () {
    it('reserves the event and queues one critical job with the payload minus the event ID', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $serverToken = ServerToken::factory()->create();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted']);

        $job = Queue::pushed(ProcessSecurityAlertJob::class)->sole();
        expect($job->serverId)->toBe($serverToken->server_id);
        expect($job->eventId)->toBe('2b8c4e1a-6f3d-4a7b-9c5e-0d1f2a3b4c5d');
        expect($job->payload)->toEqual(Arr::except(securityAlertPayload(), 'event_id'));
        expect($job->queue)->toBe(JobQueue::CRITICAL->value);
        $this->assertDatabaseHas('event_receipts', [
            'server_id' => $serverToken->server_id,
            'event_type' => SecurityAlertService::EVENT_TYPE,
            'event_id' => '2b8c4e1a-6f3d-4a7b-9c5e-0d1f2a3b4c5d',
            'response_status' => null,
        ]);
        $this->assertDatabaseCount(SecurityAlert::class, 0);
    });

    it('stores a nanosecond timestamp at microsecond precision once processed', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload([
                'occurred_at' => '2026-12-02T16:30:00.123456789Z',
            ]))
            ->assertAccepted();
        processPushedSecurityAlertJob();

        expect(SecurityAlert::query()->sole()->occurred_at->format('Y-m-d\TH:i:s.u\Z'))
            ->toBe('2026-12-02T16:30:00.123456Z');
    });
});

describe('idempotency', function () {
    it('returns 202 processing without queueing again while the alert is unprocessed', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted()
            ->assertExactJson(['status' => 'processing'])
            ->assertHeader('X-Server-Event-Processing', 'true');

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
    });

    it('replays the processed result with a replay header without queueing again', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted();
        processPushedSecurityAlertJob();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertOk()
            ->assertExactJson(['status' => 'ingested', 'alert_id' => SecurityAlert::query()->sole()->id])
            ->assertHeader('X-Server-Event-Replayed', 'true');

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
        $this->assertDatabaseCount(SecurityAlert::class, 1);
    });

    it('returns 409 for an event ID reused with a different payload without queueing it', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $serverToken = ServerToken::factory()->create();
        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted();

        $this->withServerToken($serverToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload([
                'description' => 'A different description for the same event.',
            ]))
            ->assertConflict();

        Queue::assertPushed(ProcessSecurityAlertJob::class, 1);
        processPushedSecurityAlertJob();
        $this->assertDatabaseHas(SecurityAlert::class, [
            'description' => 'A disallowed item was found in the player inventory.',
        ]);
    });

    it('reserves the same event ID separately for two servers but stores one alert', function () {
        Queue::fake([ProcessSecurityAlertJob::class]);
        $firstServerToken = ServerToken::factory()->create();
        $secondServerToken = ServerToken::factory()->create();

        $this->withServerToken($firstServerToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted']);
        $this->withServerToken($secondServerToken)
            ->postJson('http://api.localhost/v3/server/ingest/security-alerts', securityAlertPayload())
            ->assertAccepted()
            ->assertExactJson(['status' => 'accepted']);
        Queue::pushed(ProcessSecurityAlertJob::class)->each(
            fn (ProcessSecurityAlertJob $job) => $job->handle(app(ServerEventIdempotency::class), app(SecurityAlertService::class)),
        );

        Queue::assertPushed(ProcessSecurityAlertJob::class, 2);
        $this->assertDatabaseCount(SecurityAlert::class, 1);
        expect(SecurityAlert::query()->sole()->occurrence_count)->toBe(1);
    });
});
