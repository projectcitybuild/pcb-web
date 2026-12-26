<?php

use App\Domains\Donations\UseCases\BeginDonationCheckout;
use App\Models\Account;
use App\Models\StripeProduct;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
    $this->stripe->respond('get', '/v1/prices/price_donation', [
        'id' => 'price_donation',
        'object' => 'price',
        'product' => 'prod_donation',
        'unit_amount' => 300,
        'currency' => 'aud',
        'type' => 'one_time',
    ]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

it('refuses to check out a Stripe price that is not a known product', function () {
    StripeProduct::factory()->create(['product_id' => 'prod_donation', 'price_id' => 'price_other']);

    expect(fn () => app(BeginDonationCheckout::class)->execute(Account::factory()->create(), 'price_donation', 1))
        ->toThrow(RuntimeException::class, 'StripeProduct [prod_donation] not found');

    expect($this->stripe->requestsTo('post', '/v1/checkout/sessions'))->toBe([]);
});

it('refuses to check out a product without a donation tier', function () {
    StripeProduct::factory()->create(['product_id' => 'prod_donation', 'price_id' => 'price_donation']);

    expect(fn () => app(BeginDonationCheckout::class)->execute(Account::factory()->create(), 'price_donation', 1))
        ->toThrow(RuntimeException::class, 'Cannot checkout a StripeProduct with an unassigned donation tier');

    expect($this->stripe->requestsTo('post', '/v1/checkout/sessions'))->toBe([]);
});
