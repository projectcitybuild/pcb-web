<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Domains\Donations\Listeners\DonationListener;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Role::factory()->donor()->create();
    $this->donationTier = DonationTier::factory()->for(Role::factory())->create();
    $this->product = StripeProduct::factory()->for($this->donationTier)->create();

    Notification::fake();
});

/**
 * @param  array<string, mixed>  $attributes
 */
function donationPaymentWithPendingFulfilment(StripeProduct $product, array $attributes = []): Payment
{
    $payment = Payment::factory()
        ->for(Account::factory())
        ->product($product)
        ->create($attributes);
    app(PaymentFulfilmentOutbox::class)->enqueue($payment);
    DB::table('payment_fulfilment_outbox')->where('payment_id', $payment->id)->update(['delivered_at' => now()]);

    return $payment;
}

it('handles PaymentCreated on the critical queue', function () {
    Queue::fake();
    $payment = Payment::factory()->create();

    PaymentCreated::dispatch($payment);

    Queue::assertPushedOn(
        JobQueue::CRITICAL->value,
        CallQueuedListener::class,
        fn (CallQueuedListener $job): bool => $job->class === DonationListener::class,
    );
});

it('fulfils the donation for the payment and marks the fulfilment as done', function () {
    $this->travelTo('2026-03-15 12:00:00');
    $payment = donationPaymentWithPendingFulfilment($this->product, [
        'original_unit_amount' => 500,
        'paid_unit_amount' => 450,
        'unit_quantity' => 2,
    ]);

    app(DonationListener::class)->handle(new PaymentCreated($payment));

    $this->assertDatabaseHas(Donation::tableName(), [
        'payment_id' => $payment->id,
        'account_id' => $payment->account_id,
        'amount' => 1000,
        'is_public' => false,
    ]);
    $this->assertDatabaseHas(DonationPerk::tableName(), [
        'account_id' => $payment->account_id,
        'donation_tier_id' => $this->donationTier->id,
        'expires_at' => '2026-05-15 12:00:00',
    ]);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => '2026-03-15 12:00:00',
    ]);
});

it('makes the donation public only when the donor opted in through the payment metadata', function (?array $metadata, bool $isPublic) {
    $payment = donationPaymentWithPendingFulfilment($this->product, ['metadata' => $metadata]);

    app(DonationListener::class)->handle(new PaymentCreated($payment));

    $this->assertDatabaseHas(Donation::tableName(), [
        'payment_id' => $payment->id,
        'is_public' => $isPublic,
    ]);
})->with([
    'opted in' => [['donation_is_public' => 'true'], true],
    'opted out' => [['donation_is_public' => 'false'], false],
    'unrecognised value' => [['donation_is_public' => '1'], false],
    'other metadata only' => [['name' => 'copper tier'], false],
    'no metadata' => [null, false],
]);

it('records an anonymous donation for a payment without an account and marks it fulfilled', function () {
    $this->travelTo('2026-03-15 12:00:00');
    $payment = donationPaymentWithPendingFulfilment($this->product, ['account_id' => null]);

    app(DonationListener::class)->handle(new PaymentCreated($payment));

    $this->assertDatabaseHas(Donation::tableName(), [
        'payment_id' => $payment->id,
        'account_id' => null,
    ]);
    $this->assertDatabaseCount(DonationPerk::tableName(), 0);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => '2026-03-15 12:00:00',
    ]);
});

it('fulfils a redelivered payment only once', function () {
    $payment = donationPaymentWithPendingFulfilment($this->product);
    $listener = app(DonationListener::class);
    $listener->handle(new PaymentCreated($payment));

    $listener->handle(new PaymentCreated($payment));

    $this->assertDatabaseCount(Donation::tableName(), 1);
    $this->assertDatabaseCount(DonationPerk::tableName(), 1);
});

it('leaves the fulfilment open when the donation cannot be processed', function () {
    $unknownProduct = StripeProduct::factory()->make();
    $payment = donationPaymentWithPendingFulfilment($unknownProduct);

    expect(fn () => app(DonationListener::class)->handle(new PaymentCreated($payment)))
        ->toThrow(RuntimeException::class);

    $this->assertDatabaseCount(Donation::tableName(), 0);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => null,
    ]);
});

it('reopens the fulfilment for redispatch when the listener fails permanently', function () {
    $this->travelTo('2026-03-15 12:00:00');
    $payment = donationPaymentWithPendingFulfilment($this->product);

    app(DonationListener::class)->failed(new PaymentCreated($payment), new RuntimeException('donation failed'));

    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'delivered_at' => null,
        'fulfilled_at' => null,
        'attempt_count' => 1,
        'next_attempt_at' => '2026-03-15 12:00:05',
        'last_error' => 'RuntimeException: donation failed',
    ]);
});
