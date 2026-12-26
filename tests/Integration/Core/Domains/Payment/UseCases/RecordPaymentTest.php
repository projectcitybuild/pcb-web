<?php

use App\Core\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Core\Domains\Payment\UseCases\RecordPayment;
use App\Models\Account;
use App\Models\Payment;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\UniqueConstraintViolationException;
use Money\Money;

/**
 * @param  array<string, mixed>  $overrides
 */
function recordTestPayment(array $overrides = []): Payment
{
    return app(RecordPayment::class)->save(...[
        'stripeReference' => 'cs_test_reference',
        'customerId' => 'cus_record_payment',
        'productId' => 'prod_record_payment',
        'priceId' => 'price_record_payment',
        'paidUnitAmount' => Money::USD(450),
        'originalUnitAmount' => Money::AUD(500),
        'unitQuantity' => 2,
        ...$overrides,
    ]);
}

it('records the payment for the account that owns the Stripe customer', function () {
    $account = Account::factory()->create(['stripe_id' => 'cus_record_payment']);

    $payment = recordTestPayment(['metadata' => ['donation_is_public' => 'true']]);

    expect($payment->exists)->toBeTrue();
    $this->assertDatabaseHas(Payment::tableName(), [
        'id' => $payment->id,
        'account_id' => $account->id,
        'stripe_reference' => 'cs_test_reference',
        'stripe_product' => 'prod_record_payment',
        'stripe_price' => 'price_record_payment',
        'paid_currency' => 'USD',
        'paid_unit_amount' => 450,
        'original_currency' => 'AUD',
        'original_unit_amount' => 500,
        'unit_quantity' => 2,
    ]);
    expect($payment->fresh()->metadata)->toBe(['donation_is_public' => 'true']);
});

it('records the payment without an account when the Stripe customer is unknown', function () {
    $payment = recordTestPayment(['customerId' => 'cus_unknown']);

    $this->assertDatabaseHas(Payment::tableName(), ['id' => $payment->id, 'account_id' => null]);
});

it('stores no metadata when none was given', function () {
    $payment = recordTestPayment();

    expect($payment->fresh()->metadata)->toBeNull();
});

it('returns the existing payment for a Stripe reference that was already recorded', function () {
    $existing = Payment::factory()->create(['stripe_reference' => 'cs_test_reference']);

    $payment = recordTestPayment();

    expect($payment->is($existing))->toBeTrue();
    $this->assertDatabaseCount(Payment::tableName(), 1);
});

it('returns the payment a concurrent event recorded between the lookup and the insert', function () {
    $concurrentPayment = null;
    Payment::creating(function () use (&$concurrentPayment): void {
        if ($concurrentPayment === null) {
            $concurrentPayment = Payment::factory()->createQuietly(['stripe_reference' => 'cs_test_reference']);
        }
    });

    $payment = recordTestPayment();

    expect($payment->is($concurrentPayment))->toBeTrue();
    $this->assertDatabaseCount(Payment::tableName(), 1);
});

it('rethrows a unique violation that is not on the Stripe reference', function () {
    $otherPayment = Payment::factory()->create(['stripe_reference' => 'cs_other_reference']);
    Payment::creating(function (Payment $payment) use ($otherPayment): void {
        $payment->id = $otherPayment->id;
    });

    expect(fn () => recordTestPayment())->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a payment with an invalid amount or quantity', function (array $overrides, string $message) {
    expect(fn () => recordTestPayment($overrides))
        ->toThrow(InvalidPaymentException::class, $message);

    $this->assertDatabaseCount(Payment::tableName(), 0);
})->with([
    'zero paid amount' => [['paidUnitAmount' => Money::USD(0)], 'Paid amount was zero or less'],
    'negative paid amount' => [['paidUnitAmount' => Money::USD(-1)], 'Paid amount was zero or less'],
    'zero original amount' => [['originalUnitAmount' => Money::AUD(0)], 'Expected amount was zero or less'],
    'negative original amount' => [['originalUnitAmount' => Money::AUD(-1)], 'Expected amount was zero or less'],
    'zero quantity' => [['unitQuantity' => 0], 'Quantity purchased was zero'],
    'negative quantity' => [['unitQuantity' => -1], 'Quantity purchased was zero'],
]);

it('accepts the smallest valid amount and quantity', function () {
    $payment = recordTestPayment([
        'paidUnitAmount' => Money::USD(1),
        'originalUnitAmount' => Money::AUD(1),
        'unitQuantity' => 1,
    ]);

    $this->assertDatabaseHas(Payment::tableName(), [
        'id' => $payment->id,
        'paid_unit_amount' => 1,
        'original_unit_amount' => 1,
        'unit_quantity' => 1,
    ]);
});

it('reports an invalid payment, since queued listeners have no response to show it in', function () {
    expect(app(ExceptionHandler::class)->shouldReport(new InvalidPaymentException('Quantity purchased was zero')))
        ->toBeTrue();
});
