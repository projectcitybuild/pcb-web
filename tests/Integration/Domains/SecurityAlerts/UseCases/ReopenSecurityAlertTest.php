<?php

use App\Core\Data\Exceptions\InvalidInputException;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Domains\SecurityAlerts\UseCases\ReopenSecurityAlert;
use App\Models\Account;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

it('reopens a closed alert and reactivates its free deduplication key', function () {
    $account = Account::factory()->create();
    $alert = SecurityAlert::factory()->create([
        'deduplication_key' => 'invalid-item:player-123',
        'active_deduplication_key' => null,
        'status' => 'closed',
        'closed_at' => '2026-12-20 10:00:00',
        'closed_by' => $account->id,
        'resolution_reason' => 'false_positive',
    ]);
    SecurityAlert::factory()->create([
        'deduplication_key' => 'invalid-item:player-123',
        'active_deduplication_key' => null,
        'status' => 'closed',
    ]);

    app(ReopenSecurityAlert::class)->execute($alert, $account);

    $this->assertDatabaseHas(SecurityAlert::class, [
        'id' => $alert->id,
        'status' => SecurityAlertStatus::OPEN->value,
        'active_deduplication_key' => 'invalid-item:player-123',
        'closed_at' => null,
        'closed_by' => null,
        'resolution_reason' => null,
    ]);
    $this->assertDatabaseHas(SecurityAlertActivity::class, [
        'security_alert_id' => $alert->id,
        'account_id' => $account->id,
        'action' => 'reopened',
        'metadata' => json_encode(['previous_resolution_reason' => 'false_positive']),
    ]);
});

it('refuses to reopen an alert that is not closed', function (string $status) {
    $alert = SecurityAlert::factory()->create(['status' => $status]);

    expect(fn () => app(ReopenSecurityAlert::class)->execute($alert, Account::factory()->create()))
        ->toThrow(InvalidInputException::class, 'Only closed alerts can be reopened.');

    expect($alert->fresh()->status->value)->toBe($status);
    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
})->with(['open', 'investigating']);
