<?php

use App\Domains\Donations\Notifications\DonationPerkStartedNotification;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\JsonFixture;

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

/**
 * Posts the event to Cashier's webhook endpoint, signed like Stripe signs it.
 *
 * @param  array<string, mixed>  $event
 */
function postSignedStripeWebhook(array $event): TestResponse
{
    $payload = json_encode($event, JSON_THROW_ON_ERROR);
    // Stripe verifies the signature timestamp against the real clock, not the test clock.
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test_secret');

    return test()->call(
        'POST',
        route('cashier.webhook'),
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ],
        content: $payload,
    );
}

it('turns a paid Stripe checkout webhook into a fulfilled donation exactly once', function () {
    Notification::fake();
    config(['cashier.webhook.secret' => 'whsec_test_secret']);
    $this->travelTo('2026-03-15 12:00:00');
    $donorRole = Role::factory()->donor()->create();
    $tier = DonationTier::factory()->for(Role::factory())->create();
    StripeProduct::factory()->for($tier)->create([
        'product_id' => 'prod_JxFaAltmFPewxs',
        'price_id' => 'price_1JJL5mAtUyfM4v5IJNHp1Tk2',
    ]);
    $account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
    $price = [
        'id' => 'price_1JJL5mAtUyfM4v5IJNHp1Tk2',
        'object' => 'price',
        'product' => 'prod_JxFaAltmFPewxs',
        'unit_amount' => 300,
        'currency' => 'aud',
        'type' => 'one_time',
    ];
    $sessionId = 'cs_test_a1FFUz3j8Eep2bi6g2odAIKLQiNJ2h9FbuOxapbOb27jARgyy8meahOrlS';
    $this->stripe->respond('get', '/v1/checkout/sessions/'.$sessionId.'/line_items', [
        'object' => 'list',
        'url' => '/v1/checkout/sessions/'.$sessionId.'/line_items',
        'has_more' => false,
        'data' => [['id' => 'li_1', 'object' => 'item', 'quantity' => 2, 'price' => $price]],
    ]);
    $this->stripe->respond('get', '/v1/prices/price_1JJL5mAtUyfM4v5IJNHp1Tk2', $price);
    $webhook = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');
    $webhook['data']['object']['metadata'] = ['donation_is_public' => 'true'];

    postSignedStripeWebhook($webhook)->assertOk();
    $this->travelTo('2026-03-16 12:00:00');
    postSignedStripeWebhook($webhook)->assertOk();

    $payment = Payment::sole();
    expect($payment->account_id)->toBe($account->id);
    $this->assertDatabaseHas(Donation::tableName(), [
        'payment_id' => $payment->id,
        'account_id' => $account->id,
        'amount' => 600,
        'is_public' => true,
    ]);
    $this->assertDatabaseCount(Donation::tableName(), 1);
    $this->assertDatabaseHas(DonationPerk::tableName(), [
        'account_id' => $account->id,
        'donation_tier_id' => $tier->id,
        'is_active' => true,
        'expires_at' => '2026-05-15 12:00:00',
    ]);
    $this->assertDatabaseCount(DonationPerk::tableName(), 1);
    $this->assertDatabaseHas('roles_accounts', ['account_id' => $account->id, 'role_id' => $donorRole->id]);
    $this->assertDatabaseHas('payment_fulfilment_outbox', [
        'payment_id' => $payment->id,
        'delivered_at' => '2026-03-15 12:00:00',
        'fulfilled_at' => '2026-03-15 12:00:00',
    ]);
    Notification::assertSentToTimes($account, DonationPerkStartedNotification::class, 1);
});

it('rejects a webhook that Stripe did not sign', function () {
    config(['cashier.webhook.secret' => 'whsec_test_secret']);
    $webhook = JsonFixture::loadFromStorage('stripe/webhook-checkout-session-completed.json');

    $this->postJson(route('cashier.webhook'), $webhook, ['Stripe-Signature' => 't='.time().',v1=forged'])
        ->assertForbidden();

    expect($this->stripe->requestCount())->toBe(0);
    $this->assertDatabaseCount(Payment::tableName(), 0);
    $this->assertDatabaseCount('event_receipts', 0);
});
