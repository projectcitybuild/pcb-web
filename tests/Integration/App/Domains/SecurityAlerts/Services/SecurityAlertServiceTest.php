<?php

use App\Domains\SecurityAlerts\Data\SecurityAlertData;
use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertCreatedNotification;
use App\Domains\SecurityAlerts\Services\SecurityAlertService;
use App\Models\SecurityAlert;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

function internalSecurityAlertData(string $eventId, array $overrides = []): SecurityAlertData
{
    return SecurityAlertData::fromPayload($eventId, array_replace([
        'type' => 'inventory.invalid_item',
        'detector' => 'watchdog.invalid_item',
        'severity' => 'high',
        'occurred_at' => '2026-12-02T16:30:00Z',
        'title' => 'Invalid item detected',
        'description' => 'A disallowed item was detected.',
        'deduplication_key' => 'invalid-item:player-123',
        'evidence' => [
            'findings' => [
                ['item_metadata' => ['material' => 'example:illegal_item']],
            ],
        ],
        'player' => [
            'uuid' => '123e4567-e89b-12d3-a456-426614174000',
            'name' => 'ExamplePlayer',
        ],
    ], $overrides));
}

describe('creating', function () {
    it('creates an open alert from the event data', function () {
        $alert = app(SecurityAlertService::class)->createOrGroup(
            internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'),
        );

        $this->assertModelExists($alert);
        expect($alert->refresh()->only([
            'event_id', 'type', 'detector', 'severity', 'player_uuid', 'player_name', 'title', 'description',
            'deduplication_key', 'active_deduplication_key', 'status', 'occurrence_count', 'evidence',
        ]))->toEqual([
            'event_id' => '3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f',
            'type' => 'inventory.invalid_item',
            'detector' => 'watchdog.invalid_item',
            'severity' => SecurityAlertSeverity::HIGH,
            'player_uuid' => '123e4567e89b12d3a456426614174000',
            'player_name' => 'ExamplePlayer',
            'title' => 'Invalid item detected',
            'description' => 'A disallowed item was detected.',
            'deduplication_key' => 'invalid-item:player-123',
            'active_deduplication_key' => 'invalid-item:player-123',
            'status' => SecurityAlertStatus::OPEN,
            'occurrence_count' => 1,
            'evidence' => ['findings' => [['item_metadata' => ['material' => 'example:illegal_item']]]],
        ]);
        expect($alert->occurred_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00');
        expect($alert->first_seen_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00');
        expect($alert->last_seen_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00');
    });

    it('creates an alert without a player', function () {
        $data = SecurityAlertData::fromPayload('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f', [
            'type' => 'server.config_changed',
            'detector' => 'watchdog.config',
            'severity' => 'low',
            'occurred_at' => '2026-12-02T16:30:00Z',
            'title' => 'Config changed',
            'description' => 'A configuration file changed.',
            'deduplication_key' => 'config-changed',
            'evidence' => ['findings' => []],
        ]);

        $alert = app(SecurityAlertService::class)->createOrGroup($data);

        expect($alert->refresh()->player_uuid)->toBeNull();
        expect($alert->player_name)->toBeNull();
    });

    it('returns the existing alert without grouping when the same event ID is processed again', function () {
        $service = app(SecurityAlertService::class);
        $alert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));

        $repeated = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));

        expect($repeated->is($alert))->toBeTrue();
        expect($alert->refresh()->occurrence_count)->toBe(1);
        $this->assertDatabaseCount(SecurityAlert::class, 1);
    });

    it('creates a new alert rather than reopening a closed one with the same deduplication key', function () {
        $service = app(SecurityAlertService::class);
        $closedAlert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));
        $closedAlert->forceFill(['status' => SecurityAlertStatus::CLOSED, 'active_deduplication_key' => null])->save();

        $newAlert = $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a'));

        expect($newAlert->is($closedAlert))->toBeFalse();
        expect($newAlert->status)->toBe(SecurityAlertStatus::OPEN);
        expect($closedAlert->refresh()->status)->toBe(SecurityAlertStatus::CLOSED);
        $this->assertDatabaseCount(SecurityAlert::class, 2);
    });

    it('rethrows the unique violation when a retry still cannot claim the deduplication key', function () {
        $service = app(SecurityAlertService::class);
        $staleAlert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));
        $staleAlert->forceFill(['status' => SecurityAlertStatus::CLOSED])->save();

        expect(fn () => $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a')))
            ->toThrow(QueryException::class);

        $this->assertDatabaseCount(SecurityAlert::class, 1);
    });
});

describe('grouping', function () {
    it('groups a later detection into the open alert and keeps the first evidence', function () {
        $service = app(SecurityAlertService::class);
        $first = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));

        $grouped = $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a', [
            'occurred_at' => '2026-12-02T17:00:00Z',
            'evidence' => ['findings' => [['item_metadata' => ['material' => 'different:item']]]],
        ]));

        expect($grouped->is($first))->toBeTrue();
        $first->refresh();
        expect($first->occurrence_count)->toBe(2);
        expect($first->first_seen_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00');
        expect($first->last_seen_at->toIso8601String())->toBe('2026-12-02T17:00:00+00:00');
        expect($first->evidence)->toBe(['findings' => [['item_metadata' => ['material' => 'example:illegal_item']]]]);
        $this->assertDatabaseCount(SecurityAlert::class, 1);
    });

    it('moves first seen back but keeps last seen when an earlier detection arrives late', function () {
        $service = app(SecurityAlertService::class);
        $alert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));

        $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a', [
            'occurred_at' => '2026-12-02T16:00:00Z',
        ]));

        $alert->refresh();
        expect($alert->first_seen_at->toIso8601String())->toBe('2026-12-02T16:00:00+00:00');
        expect($alert->last_seen_at->toIso8601String())->toBe('2026-12-02T16:30:00+00:00');
    });

    it('groups a detection into an alert that is under investigation', function () {
        $service = app(SecurityAlertService::class);
        $alert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));
        $alert->forceFill(['status' => SecurityAlertStatus::INVESTIGATING])->save();

        $grouped = $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a'));

        expect($grouped->is($alert))->toBeTrue();
        expect($alert->refresh()->occurrence_count)->toBe(2);
        expect($alert->status)->toBe(SecurityAlertStatus::INVESTIGATING);
    });
});

describe('notifications', function () {
    it('notifies Discord once for a new alert and not for repeats or grouped detections', function () {
        Notification::fake();
        config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
        $service = app(SecurityAlertService::class);
        $alert = $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));

        $service->createOrGroup(internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f'));
        $service->createOrGroup(internalSecurityAlertData('4d5e6f7a-8b9c-4d0e-9f1a-2b3c4d5e6f7a'));

        Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, 1);
    });

    it('notifies Discord only for high and critical alerts', function (string $severity, int $notificationCount) {
        Notification::fake();
        config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);

        $alert = app(SecurityAlertService::class)->createOrGroup(
            internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f', ['severity' => $severity]),
        );

        Notification::assertSentToTimes($alert, SecurityAlertCreatedNotification::class, $notificationCount);
    })->with([
        'low severity' => ['low', 0],
        'medium severity' => ['medium', 0],
        'high severity' => ['high', 1],
        'critical severity' => ['critical', 1],
    ]);

    it('keeps the alert and logs a warning when no Discord channel is configured', function (?string $webhook) {
        Notification::fake();
        Log::spy();
        config(['discord.webhook_security_alert_channel' => $webhook]);

        $alert = app(SecurityAlertService::class)->createOrGroup(
            internalSecurityAlertData('3c4d5e6f-7a8b-4c9d-8e0f-1a2b3c4d5e6f', ['severity' => 'critical']),
        );

        $this->assertModelExists($alert);
        Notification::assertNothingSent();
        Log::shouldHaveReceived('warning')->once()->with(
            'A security alert was persisted without a Discord notification channel.',
            ['alert_id' => $alert->id, 'severity' => 'critical'],
        );
    })->with(['missing' => [null], 'blank' => ['  ']]);
});
