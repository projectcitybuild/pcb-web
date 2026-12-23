<?php

use App\Core\Data\Exceptions\InvalidInputException;
use App\Domains\SecurityAlerts\Data\SecurityAlertStatus;
use App\Domains\SecurityAlerts\UseCases\MarkSecurityAlertInvestigating;
use App\Models\Account;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

it('marks an open alert as investigating and records the activity', function () {
    $account = Account::factory()->create();
    $alert = SecurityAlert::factory()->create(['status' => 'open']);

    app(MarkSecurityAlertInvestigating::class)->execute($alert, $account);

    expect($alert->fresh()->status)->toBe(SecurityAlertStatus::INVESTIGATING);
    $this->assertDatabaseHas(SecurityAlertActivity::class, [
        'security_alert_id' => $alert->id,
        'account_id' => $account->id,
        'action' => 'investigating',
        'metadata' => json_encode(['status' => 'investigating']),
    ]);
});

it('records no activity when the alert is already being investigated', function () {
    $alert = SecurityAlert::factory()->create(['status' => 'investigating']);

    app(MarkSecurityAlertInvestigating::class)->execute($alert, Account::factory()->create());

    expect($alert->fresh()->status)->toBe(SecurityAlertStatus::INVESTIGATING);
    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
});

it('refuses to investigate a closed alert until it is reopened', function () {
    $alert = SecurityAlert::factory()->create([
        'status' => 'closed',
        'active_deduplication_key' => null,
        'resolution_reason' => 'false_positive',
    ]);

    expect(fn () => app(MarkSecurityAlertInvestigating::class)->execute($alert, Account::factory()->create()))
        ->toThrow(InvalidInputException::class, 'Reopen this alert before investigating it.');

    expect($alert->fresh()->status)->toBe(SecurityAlertStatus::CLOSED);
    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
});
