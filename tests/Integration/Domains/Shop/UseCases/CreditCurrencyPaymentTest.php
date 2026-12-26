<?php

use App\Domains\Shop\UseCases\CreditCurrencyPayment;
use App\Models\Account;
use App\Models\Payment;
use App\Models\StripeProduct;

function currencyPayment(array $attributes = []): Payment
{
    return Payment::factory()
        ->for(Account::factory())
        ->product(StripeProduct::factory()->currencyPack()->create(['currency_amount' => 500]))
        ->create(['unit_quantity' => 1, ...$attributes]);
}

it('credits every pack of a payment once, however often it runs', function () {
    $payment = currencyPayment(['unit_quantity' => 2]);

    app(CreditCurrencyPayment::class)->execute($payment);
    app(CreditCurrencyPayment::class)->execute($payment);

    expect($payment->account->fresh()->currency_balance)->toBe(1000);
});

it('credits nothing if the payment was reversed first', function () {
    $payment = currencyPayment(['reversed_at' => now()]);

    app(CreditCurrencyPayment::class)->execute($payment);

    expect($payment->account->fresh()->currency_balance)->toBe(0);
});

it('fails for a payment without an account, so that it stays unfulfilled', function () {
    $payment = currencyPayment(['account_id' => null]);

    expect(fn () => app(CreditCurrencyPayment::class)->execute($payment))->toThrow(RuntimeException::class, 'has no account');
});
