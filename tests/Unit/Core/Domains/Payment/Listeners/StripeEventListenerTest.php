<?php

use App\Core\Data\JobQueue;
use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Listeners\StripeEventListener;
use App\Models\Account;
use App\Models\Payment;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Cashier\Events\WebhookReceived;
use Stripe\Exception\ApiErrorException;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\JsonFixture;

const STRIPE_LISTENER_CUSTOMER = 'cus_JyjQ8xLdu1UmFs';
const STRIPE_LISTENER_SESSION = 'cs_test_a1FFUz3j8Eep2bi6g2odAIKLQiNJ2h9FbuOxapbOb27jARgyy8meahOrlS';
const STRIPE_LISTENER_INVOICE = 'in_1JRJcsAtUyfM4v5IrF9fv0me';
const STRIPE_LISTENER_ONE_TIME_PRICE = 'price_1JJL5mAtUyfM4v5IJNHp1Tk2';
const STRIPE_LISTENER_RECURRING_PRICE = 'price_1JJL5mAtUyfM4v5ISwJrrVur';
const STRIPE_LISTENER_PRODUCT = 'prod_JxFaAltmFPewxs';

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
    // Fake only PaymentCreated so Eloquent model events still fire in the race and retry tests.
    Event::fake([PaymentCreated::class]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

/**
 * @return array<string, mixed>
 */
function stripeListenerPrice(string $id, int $unitAmount, string $type, string $currency = 'aud'): array
{
    return [
        'id' => $id,
        'object' => 'price',
        'product' => STRIPE_LISTENER_PRODUCT,
        'unit_amount' => $unitAmount,
        'currency' => $currency,
        'type' => $type,
    ];
}

/**
 * Fakes the line item Stripe returns for the fixture's checkout session, and the catalogue price it was bought at.
 */
function fakeStripeCheckoutSession(
    FakeStripeHttpClient $stripe,
    int $paidUnitAmount = 300,
    int $originalUnitAmount = 300,
    int $quantity = 1,
    string $type = 'one_time',
): void {
    $stripe->respond('get', '/v1/checkout/sessions/'.STRIPE_LISTENER_SESSION.'/line_items', [
        'object' => 'list',
        'url' => '/v1/checkout/sessions/'.STRIPE_LISTENER_SESSION.'/line_items',
        'has_more' => false,
        'data' => [[
            'id' => 'li_1',
            'object' => 'item',
            'quantity' => $quantity,
            'price' => stripeListenerPrice(STRIPE_LISTENER_ONE_TIME_PRICE, $paidUnitAmount, $type),
        ]],
    ]);
    $stripe->respond('get', '/v1/prices/'.STRIPE_LISTENER_ONE_TIME_PRICE, stripeListenerPrice(STRIPE_LISTENER_ONE_TIME_PRICE, $originalUnitAmount, $type));
}

function fakeStripeRecurringPrice(FakeStripeHttpClient $stripe, int $unitAmount = 300): void
{
    $stripe->respond('get', '/v1/prices/'.STRIPE_LISTENER_RECURRING_PRICE, stripeListenerPrice(STRIPE_LISTENER_RECURRING_PRICE, $unitAmount, 'recurring'));
}

/**
 * @return array<string, mixed>
 */
function checkoutSessionEvent(string $type = 'checkout.session.completed', string $paymentStatus = 'paid'): array
{
    $json = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
    $json['type'] = $type;
    $json['data']['object']['payment_status'] = $paymentStatus;

    return $json;
}

/**
 * @return array<string, mixed>
 */
function invoicePaidEvent(): array
{
    return JsonFixture::loadFromStorage('stripe/webhook-invoice-paid.json');
}

function handleStripeEvent(array $payload): void
{
    app(StripeEventListener::class)->handle(new WebhookReceived($payload));
}

it('queues webhook handling on the critical queue', function () {
    Queue::fake();

    event(new WebhookReceived(checkoutSessionEvent()));

    Queue::assertPushedOn(
        JobQueue::CRITICAL->value,
        CallQueuedListener::class,
        fn (CallQueuedListener $job): bool => $job->class === StripeEventListener::class,
    );
});

it('ignores event types it does not handle', function (string $type) {
    $json = checkoutSessionEvent();
    $json['type'] = $type;

    handleStripeEvent($json);

    expect($this->stripe->requestCount())->toBe(0);
    $this->assertDatabaseCount(Payment::tableName(), 0);
    $this->assertDatabaseCount('event_receipts', 0);
    Event::assertNotDispatched(PaymentCreated::class);
})->with([
    'checkout.session.expired',
    'invoice.payment_failed',
    'customer.subscription.deleted',
]);

describe('one time payment', function () {
    it('records the paid amount from the line item and the original amount from the catalogue price', function () {
        $account = Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe, paidUnitAmount: 250, originalUnitAmount: 300, quantity: 3);

        handleStripeEvent(checkoutSessionEvent());

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_reference' => STRIPE_LISTENER_SESSION,
            'stripe_price' => STRIPE_LISTENER_ONE_TIME_PRICE,
            'stripe_product' => STRIPE_LISTENER_PRODUCT,
            'paid_unit_amount' => 250,
            'paid_currency' => 'AUD',
            'original_unit_amount' => 300,
            'original_currency' => 'AUD',
            'unit_quantity' => 3,
            'metadata' => null,
        ]);
        expect($this->stripe->requestsTo('get', '/v1/checkout/sessions/'.STRIPE_LISTENER_SESSION.'/line_items'))
            ->toBe([['limit' => 1]]);
    });

    it('dispatches PaymentCreated and marks the fulfilment as delivered', function () {
        $this->travelTo('2026-03-01 10:00:00');
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);

        handleStripeEvent(checkoutSessionEvent());

        $payment = Payment::sole();
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($payment));
        $this->assertDatabaseHas('payment_fulfilment_outbox', [
            'payment_id' => $payment->id,
            'attempt_count' => 0,
            'delivered_at' => '2026-03-01 10:00:00',
            'fulfilled_at' => null,
        ]);
    });

    it('stores the checkout session metadata on the Payment', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        $json = checkoutSessionEvent();
        $json['data']['object']['metadata'] = ['donation_is_public' => 'true'];

        handleStripeEvent($json);

        expect(Payment::sole()->metadata)->toBe(['donation_is_public' => 'true']);
    });

    it('records a payment without an account when no account has the Stripe customer ID', function () {
        Account::factory()->create(['stripe_id' => 'cus_someone_else']);
        fakeStripeCheckoutSession($this->stripe);

        handleStripeEvent(checkoutSessionEvent());

        $this->assertDatabaseHas(Payment::tableName(), [
            'stripe_reference' => STRIPE_LISTENER_SESSION,
            'account_id' => null,
        ]);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('leaves a subscription checkout to invoice.paid', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe, type: 'recurring');

        handleStripeEvent(checkoutSessionEvent());

        $this->assertDatabaseCount(Payment::tableName(), 0);
        $this->assertDatabaseCount('event_receipts', 0);
        expect($this->stripe->requestsTo('get', '/v1/prices/'.STRIPE_LISTENER_ONE_TIME_PRICE))->toBe([]);
        Event::assertNotDispatched(PaymentCreated::class);
    });

    it('records the receipt under the platform scope, or the connected account that sent the event', function (?string $connectedAccount, string $scope) {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        $json = checkoutSessionEvent();
        if ($connectedAccount !== null) {
            $json['account'] = $connectedAccount;
        }

        handleStripeEvent($json);

        $receipt = DB::table('event_receipts')->sole();
        expect($receipt->provider)->toBe('stripe')
            ->and($receipt->scope)->toBe($scope)
            ->and($receipt->event_type)->toBe('checkout.session.completed')
            ->and($receipt->event_id)->toBe('evt_1JRbMJAtUyfM4v5IdkZ8kF9J')
            ->and($receipt->server_id)->toBeNull()
            ->and($receipt->response_status)->toBe(200)
            ->and(json_decode($receipt->response_body, true))->toBe(['payment_id' => Payment::sole()->id]);
    })->with([
        'platform event' => [null, 'platform'],
        'connected account event' => ['acct_1Connected', 'acct_1Connected'],
    ]);
});

describe('subscription payment', function () {
    it('records the paid amount from the invoice line and the original amount from the catalogue price', function () {
        $account = Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe, unitAmount: 500);
        $json = invoicePaidEvent();
        $json['data']['object']['lines']['data'][0]['quantity'] = 2;

        handleStripeEvent($json);

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_reference' => STRIPE_LISTENER_INVOICE,
            'stripe_price' => STRIPE_LISTENER_RECURRING_PRICE,
            'stripe_product' => STRIPE_LISTENER_PRODUCT,
            'paid_unit_amount' => 300,
            'paid_currency' => 'AUD',
            'original_unit_amount' => 500,
            'original_currency' => 'AUD',
            'unit_quantity' => 2,
        ]);
    });

    it('dispatches PaymentCreated for the recorded payment', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe);

        handleStripeEvent(invoicePaidEvent());

        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is(Payment::sole()));
    });

    it('stores the subscription metadata from the invoice line on the Payment', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe);
        $json = invoicePaidEvent();
        $json['data']['object']['lines']['data'][0]['metadata'] = ['donation_is_public' => 'true'];
        $json['data']['object']['parent'] = [
            'type' => 'subscription_details',
            'subscription_details' => ['metadata' => ['donation_is_public' => 'false']],
        ];

        handleStripeEvent($json);

        expect(Payment::sole()->metadata)->toBe(['donation_is_public' => 'true']);
    });

    it('stores the subscription metadata from the invoice parent when the line has none', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe);
        $json = invoicePaidEvent();
        $json['data']['object']['lines']['data'][0]['metadata'] = [];
        $json['data']['object']['parent'] = [
            'type' => 'subscription_details',
            'subscription_details' => ['metadata' => ['donation_is_public' => 'true']],
        ];

        handleStripeEvent($json);

        expect(Payment::sole()->metadata)->toBe(['donation_is_public' => 'true']);
    });

    it('stores no metadata when neither the invoice line nor its parent has any', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe);
        $json = invoicePaidEvent();
        $json['data']['object']['lines']['data'][0]['metadata'] = [];
        unset($json['data']['object']['parent']);

        handleStripeEvent($json);

        expect(Payment::sole()->metadata)->toBeNull();
    });
});

describe('delayed payment methods', function () {
    it('does not record a payment or call Stripe while the checkout session is not paid', function (string $paymentStatus) {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);

        handleStripeEvent(checkoutSessionEvent(paymentStatus: $paymentStatus));

        expect($this->stripe->requestCount())->toBe(0);
        $this->assertDatabaseCount(Payment::tableName(), 0);
        $this->assertDatabaseCount('event_receipts', 0);
        Event::assertNotDispatched(PaymentCreated::class);
    })->with(['unpaid', 'no_payment_required']);

    it('records the payment once the delayed payment succeeds', function () {
        $account = Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        handleStripeEvent(checkoutSessionEvent(paymentStatus: 'unpaid'));
        $succeeded = checkoutSessionEvent(type: 'checkout.session.async_payment_succeeded');
        $succeeded['id'] = 'evt_async_payment_succeeded';

        handleStripeEvent($succeeded);

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), [
            'account_id' => $account->id,
            'stripe_reference' => STRIPE_LISTENER_SESSION,
        ]);
        $this->assertDatabaseHas('event_receipts', [
            'event_type' => 'checkout.session.async_payment_succeeded',
            'event_id' => 'evt_async_payment_succeeded',
        ]);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('records nothing when the delayed payment fails', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        handleStripeEvent(checkoutSessionEvent(paymentStatus: 'unpaid'));
        $failed = checkoutSessionEvent(type: 'checkout.session.async_payment_failed', paymentStatus: 'unpaid');
        $failed['id'] = 'evt_async_payment_failed';

        handleStripeEvent($failed);

        expect($this->stripe->requestCount())->toBe(0);
        $this->assertDatabaseCount(Payment::tableName(), 0);
        Event::assertNotDispatched(PaymentCreated::class);
    });
});

describe('idempotency', function () {
    it('records a redelivered event only once', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        $json = checkoutSessionEvent();
        handleStripeEvent($json);

        handleStripeEvent($json);

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
        $this->assertDatabaseCount('payment_fulfilment_outbox', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('does not record or dispatch a second payment for a different event on the same Stripe object', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeRecurringPrice($this->stripe);
        $json = invoicePaidEvent();
        handleStripeEvent($json);
        $json['id'] = 'evt_redelivered_with_new_id';

        handleStripeEvent($json);

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseHas(Payment::tableName(), ['stripe_reference' => STRIPE_LISTENER_INVOICE]);
        $this->assertDatabaseCount('event_receipts', 2);
        $this->assertDatabaseCount('payment_fulfilment_outbox', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('returns the existing payment when a concurrent event records the same Stripe object first', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        // Another event commits the same Stripe object after this event's lookup but before its insert.
        $racingPayment = null;
        Payment::creating(function () use (&$racingPayment) {
            if ($racingPayment !== null) {
                return;
            }

            $racingPayment = Payment::withoutEvents(fn () => Payment::factory()->create(['stripe_reference' => STRIPE_LISTENER_SESSION]));
        });

        handleStripeEvent(checkoutSessionEvent());

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $receipt = DB::table('event_receipts')->sole();
        expect(json_decode($receipt->response_body, true))->toBe(['payment_id' => $racingPayment->id]);
        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($racingPayment));
    });

    it('can retry an event after recording fails', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
        $json = checkoutSessionEvent();
        $attempts = 0;
        Payment::creating(function () use (&$attempts) {
            if (++$attempts === 1) {
                throw new RuntimeException('database unavailable');
            }
        });

        expect(fn () => handleStripeEvent($json))->toThrow(RuntimeException::class, 'database unavailable');

        $this->assertDatabaseCount('event_receipts', 0);
        $this->assertDatabaseCount(Payment::tableName(), 0);
        $this->assertDatabaseCount('payment_fulfilment_outbox', 0);
        Event::assertNotDispatched(PaymentCreated::class);

        handleStripeEvent($json);

        $this->assertDatabaseCount(Payment::tableName(), 1);
        $this->assertDatabaseCount('event_receipts', 1);
        Event::assertDispatchedTimes(PaymentCreated::class, 1);
    });

    it('records nothing when the Stripe API call fails, so the event can be retried', function () {
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        $this->stripe->respond(
            'get',
            '/v1/checkout/sessions/'.STRIPE_LISTENER_SESSION.'/line_items',
            ['error' => ['type' => 'api_error', 'message' => 'Stripe is down']],
            status: 500,
        );

        expect(fn () => handleStripeEvent(checkoutSessionEvent()))->toThrow(ApiErrorException::class);

        $this->assertDatabaseCount('event_receipts', 0);
        $this->assertDatabaseCount(Payment::tableName(), 0);
    });
});

describe('fulfilment recovery', function () {
    it('keeps a pending fulfilment when the dispatch fails, then delivers it from the scheduled dispatcher', function () {
        $this->travelTo('2026-03-01 10:00:00');
        Account::factory()->create(['stripe_id' => STRIPE_LISTENER_CUSTOMER]);
        fakeStripeCheckoutSession($this->stripe);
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

        handleStripeEvent(checkoutSessionEvent());

        $payment = Payment::sole();
        $this->assertDatabaseHas('payment_fulfilment_outbox', [
            'payment_id' => $payment->id,
            'attempt_count' => 1,
            'next_attempt_at' => '2026-03-01 10:00:05',
            'delivered_at' => null,
            'last_error' => 'RuntimeException: queue unavailable',
        ]);
        $this->assertDatabaseCount('event_receipts', 1);

        Event::swap($fake);
        $this->travelTo('2026-03-01 10:00:05');
        $this->artisan('payment-fulfilments:dispatch')->assertSuccessful();

        Event::assertDispatched(PaymentCreated::class, fn (PaymentCreated $event): bool => $event->payment->is($payment));
        $this->assertDatabaseHas('payment_fulfilment_outbox', [
            'payment_id' => $payment->id,
            'delivered_at' => '2026-03-01 10:00:05',
            'last_error' => null,
        ]);
    });
});
