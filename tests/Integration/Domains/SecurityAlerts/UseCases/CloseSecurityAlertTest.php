<?php

use App\Core\Data\Exceptions\InvalidInputException;
use App\Domains\SecurityAlerts\Data\SecurityAlertResolutionReason;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Domains\SecurityAlerts\Notifications\SecurityAlertResolvedNotification;
use App\Domains\SecurityAlerts\UseCases\CloseSecurityAlert;
use App\Models\Account;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

it('closes an alert, releases its deduplication key and records the resolution', function () {
    Notification::fake();
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    $this->travelTo('2026-12-21 10:00:00');
    $account = Account::factory()->create();
    $assignee = Account::factory()->create();
    $alert = SecurityAlert::factory()->create([
        'status' => 'investigating',
        'deduplication_key' => 'invalid-item:player-123',
        'active_deduplication_key' => 'invalid-item:player-123',
        'assigned_to' => $assignee->id,
    ]);

    app(CloseSecurityAlert::class)->execute($alert, $account, SecurityAlertResolutionReason::CONFIRMED_VIOLATION);

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $alert->id,
        'status' => SecurityAlertStatus::CLOSED->value,
        'active_deduplication_key' => null,
        'closed_at' => '2026-12-21 10:00:00',
        'closed_by' => $account->id,
        'assigned_to' => $assignee->id,
        'resolution_reason' => SecurityAlertResolutionReason::CONFIRMED_VIOLATION->value,
    ]);
    $this->assertDatabaseHas(SecurityAlertActivity::class, [
        'security_alert_id' => $alert->id,
        'account_id' => $account->id,
        'action' => 'closed',
        'metadata' => json_encode(['resolution_reason' => SecurityAlertResolutionReason::CONFIRMED_VIOLATION->value]),
    ]);
    Notification::assertSentToTimes($alert, SecurityAlertResolvedNotification::class, 1);
});

it('refuses to close an alert that is already closed', function () {
    Notification::fake();
    config(['discord.webhook_security_alert_channel' => 'https://discord.example.test/security-alerts']);
    $closer = Account::factory()->create();
    $alert = SecurityAlert::factory()->create([
        'status' => 'closed',
        'active_deduplication_key' => null,
        'closed_at' => '2026-12-20 10:00:00',
        'closed_by' => $closer->id,
        'resolution_reason' => 'false_positive',
    ]);

    expect(fn () => app(CloseSecurityAlert::class)->execute(
        $alert,
        Account::factory()->create(),
        SecurityAlertResolutionReason::CONFIRMED_VIOLATION,
    ))->toThrow(InvalidInputException::class, 'This alert is already closed.');

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $alert->id,
        'closed_by' => $closer->id,
        'resolution_reason' => 'false_positive',
    ]);
    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
    Notification::assertNothingSent();
});

it('logs a warning instead of notifying when the Discord channel is blank', function () {
    Notification::fake();
    Log::spy();
    config(['discord.webhook_security_alert_channel' => '   ']);
    $alert = SecurityAlert::factory()->create();

    app(CloseSecurityAlert::class)->execute($alert, Account::factory()->create(), SecurityAlertResolutionReason::FALSE_POSITIVE);

    expect($alert->fresh()->status)->toBe(SecurityAlertStatus::CLOSED);
    Notification::assertNothingSent();
    Log::shouldHaveReceived('warning')
        ->with('A resolved security alert was persisted without a Discord notification channel.', ['alert_id' => $alert->id])
        ->once();
});
