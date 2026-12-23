<?php

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Models\Account;
use App\Models\Donation;
use App\Models\Payment;
use App\Models\Perk;
use App\Models\PerkGrant;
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
    $this->perk = Perk::factory()->create();
    $this->product = StripeProduct::factory()->shop()->create(['price_id' => 'price_shop', 'product_id' => 'prod_shop']);
    $this->product->perks()->create(['perk_id' => $this->perk->id, 'duration_months' => 2]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function payForShopProduct(FakeStripeHttpClient $stripe): Payment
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

it('grants the perks of a paid shop product without recording a donation', function () {
    $payment = payForShopProduct($this->stripe);

    $grant = PerkGrant::sole();
    expect($grant->account_id)->toBe($this->account->id)
        ->and($grant->perk_id)->toBe($this->perk->id)
        ->and($grant->payment_id)->toBe($payment->id)
        ->and($grant->expires_at->toDateTimeString())->toBe('2026-05-15 12:00:00');
    $this->assertDatabaseCount(Donation::tableName(), 0);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'fulfilled_at' => '2026-03-15 12:00:00',
    ]);
});

it('revokes the perks when the payment is fully refunded', function () {
    $payment = payForShopProduct($this->stripe);

    sendStripeEvent('charge.refunded', [
        'payment_intent' => $payment->stripe_payment_intent,
        'amount_refunded' => 500,
        'refunded' => true,
    ]);

    expect($payment->fresh())
        ->refunded_amount->toBe(500)
        ->reversal_reason->toBe(PaymentReversalReason::REFUNDED);
    expect(PerkGrant::sole())
        ->revoked_at->not->toBeNull()
        ->revoke_reason->toBe('Payment refunded');
});

it('keeps the perks after a partial refund', function () {
    $payment = payForShopProduct($this->stripe);

    sendStripeEvent('charge.refunded', [
        'payment_intent' => $payment->stripe_payment_intent,
        'amount_refunded' => 200,
        'refunded' => false,
    ]);

    expect($payment->fresh())->refunded_amount->toBe(200)->reversed_at->toBeNull();
    expect(PerkGrant::sole()->revoked_at)->toBeNull();
});

it('revokes the perks when a dispute withdraws the money', function () {
    $payment = payForShopProduct($this->stripe);

    sendStripeEvent('charge.dispute.funds_withdrawn', ['payment_intent' => $payment->stripe_payment_intent]);

    expect($payment->fresh()->reversal_reason)->toBe(PaymentReversalReason::DISPUTED);
    expect(PerkGrant::sole()->revoke_reason)->toBe('Payment disputed');
});

it('ignores a refund of a payment it does not know', function () {
    payForShopProduct($this->stripe);

    sendStripeEvent('charge.refunded', [
        'payment_intent' => 'pi_unknown',
        'amount_refunded' => 500,
        'refunded' => true,
    ]);

    expect(PerkGrant::sole()->revoked_at)->toBeNull();
    $this->assertDatabaseMissing('event_receipts', ['event_id' => 'evt_later']);
});
