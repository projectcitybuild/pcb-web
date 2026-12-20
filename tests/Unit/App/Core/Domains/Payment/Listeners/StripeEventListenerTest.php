<?php

use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Listeners\StripeEventListener;
use App\Models\Account;
use App\Models\Payment;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\JsonFixture;

beforeEach(function () {
    Notification::fake();
    // Fake only PaymentCreated so Eloquent model events still fire in the retry test.
    Event::fake([PaymentCreated::class]);
});

describe('one time payment', function () {
    it('creates a Payment', function () {
        $account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_price' => 'price_1JJL5mAtUyfM4v5IJNHp1Tk2',
            'stripe_product' => 'prod_JxFaAltmFPewxs',
            'paid_unit_amount' => 300,
            'paid_currency' => 'aud',
            'original_unit_amount' => 300,
            'original_currency' => 'aud',
            'unit_quantity' => 1,
        ]);
    });

    it('dispatches a PaymentCreated event', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        Event::assertDispatched(PaymentCreated::class);
    });

    it('stores the checkout session metadata on the Payment', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $json['data']['object']['metadata'] = ['donation_is_public' => 'true'];
        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        expect(Payment::firstOrFail()->metadata)->toBe(['donation_is_public' => 'true']);
    });
});

describe('subscription payment', function () {
    it('creates a Payment', function () {
        $account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_price' => 'price_1JJL5mAtUyfM4v5ISwJrrVur',
            'stripe_product' => 'prod_JxFaAltmFPewxs',
            'paid_unit_amount' => 300,
            'paid_currency' => 'AUD',
            'original_unit_amount' => 300,
            'original_currency' => 'AUD',
            'unit_quantity' => 1,
        ]);
    });

    it('dispatches a PaymentCreated event', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        Event::assertDispatched(PaymentCreated::class);
    });

    it('stores the subscription metadata from the invoice line on the Payment', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
        $json['data']['object']['lines']['data'][0]['metadata'] = ['donation_is_public' => 'true'];
        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        expect(Payment::firstOrFail()->metadata)->toBe(['donation_is_public' => 'true']);
    });

    it('stores the subscription metadata from the invoice parent when the line has none', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
        $json['data']['object']['lines']['data'][0]['metadata'] = [];
        $json['data']['object']['parent'] = [
            'type' => 'subscription_details',
            'subscription_details' => ['metadata' => ['donation_is_public' => 'true']],
        ];
        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        expect(Payment::firstOrFail()->metadata)->toBe(['donation_is_public' => 'true']);
    });
});

describe('delayed payment methods', function () {
    it('does not record a payment while the checkout session is unpaid', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $json['data']['object']['payment_status'] = 'unpaid';

        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 0);
        Event::assertNotDispatched(PaymentCreated::class);
    });

    it('does not record a payment when no payment is required', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $json['data']['object']['payment_status'] = 'no_payment_required';

        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 0);
        Event::assertNotDispatched(PaymentCreated::class);
    });

    it('records the payment once the delayed payment succeeds', function () {
        $account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $json['data']['object']['payment_status'] = 'unpaid';
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $succeeded = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $succeeded['id'] = 'evt_async_payment_succeeded';
        $succeeded['type'] = 'checkout.session.async_payment_succeeded';
        $listener->handle(new WebhookReceived($succeeded));

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_reference' => $succeeded['data']['object']['id'],
        ]);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('records nothing when the delayed payment fails', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $json['data']['object']['payment_status'] = 'unpaid';
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $json['id'] = 'evt_async_payment_failed';
        $json['type'] = 'checkout.session.async_payment_failed';
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 0);
        Event::assertNotDispatched(PaymentCreated::class);
    });
});

describe('idempotency', function () {
    it('records a redelivered event only once', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('does not record a second payment for a different event on the same Stripe object', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $json['id'] = 'evt_redelivered_with_new_id';
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), ['stripe_reference' => $json['data']['object']['id']]);
    });

    it('returns the existing payment when a concurrent event records the same Stripe object first', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
        $stripeReference = $json['data']['object']['id'];

        // Another event commits the same Stripe object after this event's lookup but before its insert.
        $raced = false;
        Payment::creating(function () use (&$raced, $stripeReference) {
            if ($raced) {
                return;
            }

            $raced = true;
            Payment::withoutEvents(fn () => Payment::factory()->create(['stripe_reference' => $stripeReference]));
        });

        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), ['stripe_reference' => $stripeReference]);
        $this->assertDatabaseCount('event_receipts', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('can retry an event after recording fails', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');

        $attempts = 0;
        Payment::creating(function () use (&$attempts) {
            if (++$attempts === 1) {
                throw new RuntimeException('database unavailable');
            }
        });

        expect(fn () => $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json)))
            ->toThrow(RuntimeException::class, 'database unavailable');

        $this->assertDatabaseCount('event_receipts', 0);
        $this->assertDatabaseCount(Payment::tableName(), 0);
        Event::assertNotDispatched(PaymentCreated::class);

        $listener = $this->app->make(StripeEventListener::class);
        $listener->handle(new WebhookReceived($json));

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });
});

describe('fulfilment recovery', function () {
    it('keeps a pending fulfilment when the dispatch fails, then delivers it from the scheduled dispatcher', function () {
        Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
        $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');

        // Fail only the PaymentCreated dispatch, as a queue outage after commit would.
        $fake = Event::getFacadeRoot();
        $failingFake = Mockery::mock($fake)->makePartial();
        $failingFake->shouldReceive('dispatch')->andReturnUsing(
            function (object|string $event, mixed ...$args) use ($fake) {
                if ($event instanceof PaymentCreated) {
                    throw new RuntimeException('queue unavailable');
                }

                return $fake->dispatch($event, ...$args);
            },
        );
        Event::swap($failingFake);

        $this->app->make(StripeEventListener::class)->handle(new WebhookReceived($json));

        $payment = Payment::firstOrFail();
        $this->assertDatabaseHas('payment_fulfilment_outbox', [
            'payment_id' => $payment->id,
            'attempt_count' => 1,
            'delivered_at' => null,
            'last_error' => 'RuntimeException: queue unavailable',
        ]);

        Event::swap($fake);
        $this->travel(1)->hour();
        $this->artisan('payment-fulfilments:dispatch')->assertSuccessful();

        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event) => $event->payment->is($payment));
        $this->assertDatabaseMissing('payment_fulfilment_outbox', [
            'payment_id' => $payment->id,
            'delivered_at' => null,
        ]);
    });
});
