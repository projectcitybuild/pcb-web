<?php

use App\Domains\SecurityAlerts\Data\SecurityAlertSeverity;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use App\Models\SecurityAlert;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

it('raises no alert when balances match their transactions', function () {
    $account = Account::factory()->create(['currency_balance' => 60]);
    CurrencyTransaction::factory()->for($account)->create(['amount' => 100]);
    CurrencyTransaction::factory()->for($account)->create(['amount' => -40, 'balance_after' => 60]);

    $this->artisan('currency:check')
        ->expectsOutput('Every balance matches its transactions.')
        ->assertSuccessful();

    expect(SecurityAlert::count())->toBe(0);
});

it('raises one alert for all mismatched balances and leaves them unchanged', function () {
    $withoutTransactions = Account::factory()->create(['currency_balance' => 500]);
    $tooLow = Account::factory()->create(['currency_balance' => 20]);
    CurrencyTransaction::factory()->for($tooLow)->create(['amount' => 100]);

    $this->artisan('currency:check')->assertSuccessful();
    $this->artisan('currency:check')->assertSuccessful();

    $alert = SecurityAlert::sole();
    expect($alert->severity)->toBe(SecurityAlertSeverity::HIGH)
        ->and($alert->occurrence_count)->toBe(2)
        ->and($alert->evidence)->toEqual([
            'account_count' => 2,
            'accounts' => [
                ['account_id' => $withoutTransactions->id, 'balance' => 500, 'ledger_total' => 0],
                ['account_id' => $tooLow->id, 'balance' => 20, 'ledger_total' => 100],
            ],
        ])
        ->and($withoutTransactions->refresh()->currency_balance)->toBe(500)
        ->and($tooLow->refresh()->currency_balance)->toBe(20);
});
