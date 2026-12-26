<?php

use App\Domains\SecurityAlerts\UseCases\AssignSecurityAlertToAccount;
use App\Models\Account;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

it('reassigns an alert from another reviewer and records the activity', function () {
    $previousAssignee = Account::factory()->create();
    $account = Account::factory()->create();
    $alert = SecurityAlert::factory()->create(['assigned_to' => $previousAssignee->id]);

    app(AssignSecurityAlertToAccount::class)->execute($alert, $account);

    expect($alert->fresh()->assigned_to)->toBe($account->id);
    $this->assertDatabaseHas(SecurityAlertActivity::class, [
        'security_alert_id' => $alert->id,
        'account_id' => $account->id,
        'action' => 'assigned',
        'metadata' => json_encode(['assigned_to' => $account->id]),
    ]);
});

it('records no activity when the alert is already assigned to the account', function () {
    $account = Account::factory()->create();
    $alert = SecurityAlert::factory()->create(['assigned_to' => $account->id]);

    app(AssignSecurityAlertToAccount::class)->execute($alert, $account);

    expect($alert->fresh()->assigned_to)->toBe($account->id);
    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
});
