<?php

use App\Core\Domains\Payment\UseCases\RecordRefund;
use App\Domains\Donations\UseCases\ExpireDonorPerks;
use App\Domains\Donations\UseCases\ProcessDonation;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Support\Facades\Notification;
use Laravel\Cashier\Events\WebhookReceived;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\JsonFixture;

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2026-03-15 12:00:00');

    $this->stripe = FakeStripeHttpClient::install();
    $this->donorRole = Role::factory()->donor()->create();
    $this->account = Account::factory()->create(['stripe_id' => 'cus_JyjQ8xLdu1UmFs']);
    $this->product = StripeProduct::factory()
        ->for(DonationTier::factory()->for(Role::factory()))
        ->create(['product_id' => 'prod_JxFaAltmFPewxs', 'price_id' => 'price_donation']);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

/**
 * Sends the webhook of a donation for one month.
 */
function receiveDonation(FakeStripeHttpClient $stripe, string $fixture, string $priceType): Payment
{
    $event = JsonFixture::loadFromStorage("stripe/{$fixture}.json");
    $price = [
        'id' => 'price_donation',
        'object' => 'price',
        'product' => 'prod_JxFaAltmFPewxs',
        'unit_amount' => 300,
        'currency' => 'aud',
        'type' => $priceType,
    ];
    $stripe->respond('get', '/v1/prices/price_donation', $price);
    if ($priceType === 'recurring') {
        $event['data']['object']['lines']['data'][0]['price'] = $price;
        $event['data']['object']['customer'] = 'cus_JyjQ8xLdu1UmFs';
    } else {
        $url = "/v1/checkout/sessions/{$event['data']['object']['id']}/line_items";
        $stripe->respond('get', $url, [
            'object' => 'list',
            'url' => $url,
            'has_more' => false,
            'data' => [['id' => 'li_1', 'object' => 'item', 'quantity' => 1, 'price' => $price]],
        ]);
    }

    event(new WebhookReceived($event));

    return Payment::sole();
}

/**
 * Fulfils a donation without going through Stripe.
 */
function donateMonths(Account $account, StripeProduct $product, int $months): Payment
{
    $payment = Payment::factory()->for($account)->product($product)->create(['unit_quantity' => $months]);
    app(ProcessDonation::class)->execute(
        account: $account,
        productId: $product->product_id,
        priceId: $product->price_id,
        paymentId: $payment->id,
        unitAmount: 300,
        unitQuantity: $months,
    );

    return $payment;
}

it('ends the donor perks when the money of a donation is returned', function (string $fixture, string $priceType, string $event, array $object) {
    $payment = receiveDonation($this->stripe, $fixture, $priceType);
    expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-04-15 12:00:00');

    $this->travelTo('2026-03-20 12:00:00');
    event(new WebhookReceived([
        'id' => 'evt_reversal',
        'type' => $event,
        'data' => ['object' => ['payment_intent' => $payment->stripe_payment_intent, ...$object]],
    ]));
    app(ExpireDonorPerks::class)->execute();

    expect(DonationPerk::sole()->is_active)->toBeFalse();
    $this->assertDatabaseMissing('account_roles', ['account_id' => $this->account->id, 'role_id' => $this->donorRole->id]);
})->with([
    'one-off' => ['webhook-checkout-session-completed', 'one_time'],
    'subscription' => ['webhook-invoice-paid', 'recurring'],
])->with([
    'refund' => ['charge.refunded', ['amount_refunded' => 300, 'refunded' => true]],
    'dispute' => ['charge.dispute.funds_withdrawn', []],
]);

it('only takes back the months of the returned donation, once', function () {
    donateMonths($this->account, $this->product, 3);
    $this->travelTo('2026-03-16 12:00:00');
    $returned = donateMonths($this->account, $this->product, 2);
    expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-08-15 12:00:00');

    app(RecordRefund::class)->refunded($returned, refundedAmount: 600, isFullRefund: true);
    app(RecordRefund::class)->disputed($returned);

    expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-06-15 12:00:00');
});

it('keeps every month of a later donation when the returned months were already used', function (int $returnedMonths, string $expiresAt) {
    $returned = donateMonths($this->account, $this->product, $returnedMonths);
    $this->travelTo('2026-04-15 11:00:00');
    donateMonths($this->account, $this->product, 1);

    $this->travelTo('2026-04-25 12:00:00');
    app(RecordRefund::class)->disputed($returned);

    expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe($expiresAt);
})->with([
    'all used' => [1, '2026-05-15 12:00:00'],
    'partly used' => [2, '2026-05-25 12:00:00'],
]);

it('ends the perks when a later donation was returned too', function () {
    $first = donateMonths($this->account, $this->product, 2);
    $second = donateMonths($this->account, $this->product, 1);

    $this->travelTo('2026-04-25 12:00:00');
    app(RecordRefund::class)->disputed($second);
    app(RecordRefund::class)->disputed($first);

    expect(DonationPerk::sole()->isActive())->toBeFalse();
});

it('keeps a perk that started after the perk of the returned donation had ended', function () {
    $returned = donateMonths($this->account, $this->product, 1);
    $this->travelTo('2026-04-20 12:00:00');
    app(ExpireDonorPerks::class)->execute();
    donateMonths($this->account, $this->product, 1);

    app(RecordRefund::class)->disputed($returned);

    expect(DonationPerk::where('is_active', true)->sole()->expires_at->toDateTimeString())->toBe('2026-05-20 12:00:00');
});

it('keeps the perks after a partial refund', function () {
    $payment = donateMonths($this->account, $this->product, 2);

    app(RecordRefund::class)->refunded($payment, refundedAmount: 100, isFullRefund: false);

    expect(DonationPerk::sole()->expires_at->toDateTimeString())->toBe('2026-05-15 12:00:00');
});

it('gives no perks for a donation that was returned before it was processed', function () {
    $payment = Payment::factory()->for($this->account)->product($this->product)->create();
    app(RecordRefund::class)->disputed($payment);

    app(ProcessDonation::class)->execute(
        account: $this->account,
        productId: $this->product->product_id,
        priceId: $this->product->price_id,
        paymentId: $payment->id,
        unitAmount: 300,
        unitQuantity: 1,
    );

    $this->assertDatabaseCount(DonationPerk::tableName(), 0);
    $this->assertDatabaseCount(Donation::tableName(), 0);
});
