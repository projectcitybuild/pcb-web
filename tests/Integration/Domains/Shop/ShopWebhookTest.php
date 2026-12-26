<?php

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\DebitCurrency;
use App\Models\Account;
use App\Models\CurrencyTransaction;
use App\Models\Donation;
use App\Models\Payment;
use App\Models\SecurityAlert;
use App\Models\StripeProduct;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\JsonFixture;

beforeEach(function () {
    // Audits are off in the console by default, but are recorded for web requests
    config(['audit.console' => true]);
    $this->travelTo('2026-03-15 12:00:00');

    $this->stripe = FakeStripeHttpClient::install();
    $this->account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
    StripeProduct::factory()->currencyPack()->create(['price_id' => 'price_shop', 'product_id' => 'prod_shop', 'currency_amount' => 500]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function payForCurrencyPack(FakeStripeHttpClient $stripe): Payment
{
    $event = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
    $sessionId = $event['data']['object']['id'];
    $price = [
        'id' => 'price_shop',
        'object' => 'price',
        'product' => 'prod_shop',
        'unit_amount' => 500,
        'currency' => 'usd',
        'type' => 'one_time',
    ];
    $stripe->respond('get', "/v1/checkout/sessions/{$sessionId}/line_items", [
        'object' => 'list',
        'url' => "/v1/checkout/sessions/{$sessionId}/line_items",
        'has_more' => false,
        'data' => [['id' => 'li_1', 'object' => 'item', 'quantity' => 1, 'price' => $price]],
    ]);
    $stripe->respond('get', '/v1/prices/price_shop', $price);

    event(new WebhookReceived($event));

    return Payment::sole();
}

/**
 * @param  array<string, mixed>  $object
 */
function sendStripeEvent(string $type, array $object, string $id = 'evt_later'): void
{
    event(new WebhookReceived(['id' => $id, 'type' => $type, 'data' => ['object' => $object]]));
}

it('credits the currency of a paid pack without recording a donation', function () {
    $payment = payForCurrencyPack($this->stripe);

    expect($this->account->fresh()->currency_balance)->toBe(500)
        ->and(CurrencyTransaction::sole()->reference->is($payment))->toBeTrue();
    $this->assertDatabaseCount(Donation::tableName(), 0);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => '2026-03-15 12:00:00',
    ]);
});

it('takes the currency back when the money is returned', function (string $event, array $object, PaymentReversalReason $reason) {
    $payment = payForCurrencyPack($this->stripe);

    sendStripeEvent($event, ['payment_intent' => $payment->stripe_payment_intent, ...$object]);

    expect($payment->fresh()->reversal_reason)->toBe($reason)
        ->and($this->account->fresh()->currency_balance)->toBe(0);
    $this->assertDatabaseCount(SecurityAlert::class, 0);
})->with([
    'full refund' => ['charge.refunded', ['amount_refunded' => 500, 'refunded' => true], PaymentReversalReason::REFUNDED],
    'dispute' => ['charge.dispute.funds_withdrawn', [], PaymentReversalReason::DISPUTED],
]);

it('takes what is left and alerts staff if some of the currency was already spent', function (int $spent, int $missing) {
    $payment = payForCurrencyPack($this->stripe);
    app(DebitCurrency::class)->execute($this->account, $spent, new CurrencyEntry(CurrencySource::PURCHASE, 'purchase:test'));

    sendStripeEvent('charge.refunded', [
        'payment_intent' => $payment->stripe_payment_intent,
        'amount_refunded' => 500,
        'refunded' => true,
    ]);

    expect($this->account->fresh()->currency_balance)->toBe(0)
        ->and(SecurityAlert::sole()->evidence)->toMatchArray(['payment_id' => $payment->id, 'missing_currency' => $missing]);
})->with([
    'some' => [300, 300],
    'all' => [500, 500],
]);

it('keeps the currency after a partial refund', function () {
    $payment = payForCurrencyPack($this->stripe);

    sendStripeEvent('charge.refunded', [
        'payment_intent' => $payment->stripe_payment_intent,
        'amount_refunded' => 200,
        'refunded' => false,
    ]);

    expect($payment->fresh())->refunded_amount->toBe(200)->reversed_at->toBeNull();
    expect($this->account->fresh()->currency_balance)->toBe(500);
});

it('ignores a refund of a payment it does not know', function () {
    payForCurrencyPack($this->stripe);

    sendStripeEvent('charge.refunded', [
        'payment_intent' => 'pi_unknown',
        'amount_refunded' => 500,
        'refunded' => true,
    ]);

    expect($this->account->fresh()->currency_balance)->toBe(500);
    $this->assertDatabaseMissing('event_receipts', ['event_id' => 'evt_later']);
});
