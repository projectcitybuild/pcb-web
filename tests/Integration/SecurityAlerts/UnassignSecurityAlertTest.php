<?php

use App\Domains\SecurityAlerts\UseCases\UnassignSecurityAlert;
use App\Models\Account;
use App\Models\SecurityAlert;
use App\Models\SecurityAlertActivity;

it('unassigns an alert and records the previous assignee', function () {
    $assignee = Account::factory()->create();
    $account = Account::factory()->create();
    $alert = SecurityAlert::factory()->create(['assigned_to' => $assignee->id]);

    app(UnassignSecurityAlert::class)->execute($alert, $account);

    expect($alert->fresh()->assigned_to)->toBeNull();
    $this->assertDatabaseHas(SecurityAlertActivity::class, [
        'security_alert_id' => $alert->id,
        'account_id' => $account->id,
        'action' => 'unassigned',
        'metadata' => json_encode(['previous_assignee_id' => $assignee->id]),
    ]);
});

it('records no activity when the alert is not assigned', function () {
    $alert = SecurityAlert::factory()->create(['assigned_to' => null]);

    app(UnassignSecurityAlert::class)->execute($alert, Account::factory()->create());

    $this->assertDatabaseCount(SecurityAlertActivity::class, 0);
});
