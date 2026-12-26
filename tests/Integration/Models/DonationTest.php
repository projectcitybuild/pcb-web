<?php

namespace Tests\Integration\Models;

use App\Models\Account;
use App\Models\Donation;
use App\Models\Payment;

it('shows the donor publicly only when the donation is public and has an account', function (bool $isPublic, bool $hasAccount, bool $isShown) {
    $donation = Donation::factory()->create([
        'is_public' => $isPublic,
        'account_id' => $hasAccount ? Account::factory()->create()->id : null,
    ]);

    expect($donation->isDonorShownPublicly())->toBe($isShown);
})->with([
    'public with an account' => [true, true, true],
    'public without an account' => [true, false, false],
    'private with an account' => [false, true, false],
    'private without an account' => [false, false, false],
]);

it('formats the paid unit amount in the paid currency', function (string $currency, int $amount, string $formatted) {
    $donation = Donation::factory()
        ->for(Payment::factory()->state(['paid_currency' => $currency, 'paid_unit_amount' => $amount, 'unit_quantity' => 3]))
        ->create();

    expect($donation->formattedPaidAmount())->toBe($formatted);
})->with([
    'US dollars' => ['usd', 1250, '$12.50'],
    'Australian dollars' => ['aud', 300, 'A$3.00'],
]);

it('formats the total paid across every unit bought', function () {
    $donation = Donation::factory()
        ->for(Payment::factory()->state(['paid_currency' => 'usd', 'paid_unit_amount' => 400, 'unit_quantity' => 3]))
        ->create();

    expect($donation->formattedTotalPaidAmount())->toBe('$12.00');
});

it('formats a legacy donation without a payment from its amount in US cents', function () {
    $donation = Donation::factory()->create(['amount' => 2500, 'payment_id' => null]);

    expect($donation->formattedPaidAmount())->toBe('$25.00')
        ->and($donation->formattedTotalPaidAmount())->toBe('$25.00');
});
