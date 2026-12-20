<?php

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Domains\Donations\Listeners\DonationListener;
use App\Domains\Donations\UseCases\ProcessDonation;
use App\Models\Account;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;

beforeEach(function () {});

it('calls ProcessDonation on PaymentCreated event', function () {
    $donationTier = DonationTier::factory()
        ->for(Role::factory())
        ->create();

    $product = StripeProduct::factory()
        ->for($donationTier)
        ->create();

    $payment = Payment::factory()
        ->for(Account::factory())
        ->product($product)
        ->create();

    $processDonation = mock(ProcessDonation::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')
        ->with(
            $payment->account,
            $payment->stripe_product,
            $payment->stripe_price,
            $payment->id,
            $payment->original_unit_amount,
            $payment->unit_quantity,
            false,
        )
        ->once()
        ->andReturnNull(),
    );
    $listener = new DonationListener($processDonation, app(PaymentFulfilmentOutbox::class));
    $listener->handle(new PaymentCreated($payment));
});

it('marks the outbox row fulfilled once ProcessDonation succeeds', function () {
    $payment = Payment::factory()->for(Account::factory())->create();
    app(PaymentFulfilmentOutbox::class)->enqueue($payment);

    $processDonation = mock(ProcessDonation::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->once());
    $listener = new DonationListener($processDonation, app(PaymentFulfilmentOutbox::class));
    $listener->handle(new PaymentCreated($payment));

    $this->assertDatabaseHas('payment_fulfilment_outbox', ['payment_id' => $payment->id]);
    $this->assertDatabaseMissing('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => null,
    ]);
});

it('reopens the outbox row for redispatch when the listener fails permanently', function () {
    $payment = Payment::factory()->for(Account::factory())->create();
    $outbox = app(PaymentFulfilmentOutbox::class);
    $outbox->enqueue($payment);
    DB::table('payment_fulfilment_outbox')
        ->where('payment_id', $payment->id)
        ->update(['delivered_at' => now()]);

    $processDonation = mock(ProcessDonation::class);
    $listener = new DonationListener($processDonation, $outbox);
    $listener->failed(new PaymentCreated($payment), new RuntimeException('donation failed'));

    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'delivered_at' => null,
        'fulfilled_at' => null,
        'attempt_count' => 1,
        'last_error' => 'RuntimeException: donation failed',
    ]);
});

it('passes the public preference from the payment metadata to ProcessDonation', function (?array $metadata, bool $isPublic) {
    $payment = Payment::factory()->for(Account::factory())->create(['metadata' => $metadata]);

    $processDonation = mock(ProcessDonation::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')
        ->withArgs(fn (...$args) => $args[6] === $isPublic)
        ->once()
        ->andReturnNull(),
    );
    $listener = new DonationListener($processDonation, app(PaymentFulfilmentOutbox::class));
    $listener->handle(new PaymentCreated($payment));
})->with([
    'opted in' => [['donation_is_public' => 'true'], true],
    'opted out' => [['donation_is_public' => 'false'], false],
    'no metadata' => [null, false],
]);
