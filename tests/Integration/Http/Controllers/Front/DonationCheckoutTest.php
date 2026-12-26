<?php

namespace Tests\Integration\Http\Controllers\Front;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\DonationTier;
use App\Models\Role;
use App\Models\StripeProduct;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
    $this->stripe->respond('post', '/v1/checkout/sessions', [
        'id' => 'cs_test_checkout',
        'object' => 'checkout.session',
        'url' => 'https://checkout.stripe.test/c/pay/cs_test_checkout',
    ]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

/**
 * Creates a donation tier product and fakes Stripe's copy of its price.
 */
function donationCheckoutProduct(FakeStripeHttpClient $stripe, string $priceType, string $tierName = 'Copper Tier'): StripeProduct
{
    $product = StripeProduct::factory()
        ->for(DonationTier::factory()->for(Role::factory())->state(['name' => $tierName]))
        ->create([
            'price_id' => 'price_'.$priceType,
            'product_id' => 'prod_donation',
        ]);
    $stripe->respond('get', '/v1/prices/'.$product->price_id, [
        'id' => $product->price_id,
        'object' => 'price',
        'product' => $product->product_id,
        'unit_amount' => 300,
        'currency' => 'aud',
        'type' => $priceType,
    ]);

    return $product;
}

it('redirects to a Stripe checkout for a one-off donation of the chosen number of months', function () {
    $product = donationCheckoutProduct($this->stripe, 'one_time');
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);
    $this->stripe->respond('get', '/v1/customers/cus_existing', ['id' => 'cus_existing', 'object' => 'customer']);

    $response = $this->actingAs($account)->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), [
        'price_id' => $product->price_id,
        'quantity' => 3,
        'is_public' => true,
    ]);

    $response->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout')
        ->assertStatus(303);
    $session = $this->stripe->requestsTo('post', '/v1/checkout/sessions')[0];
    expect($session['mode'])->toBe('payment')
        ->and($session['customer'])->toBe('cus_existing')
        ->and($session['line_items'])->toBe([['price' => 'price_one_time', 'quantity' => 3]])
        ->and($session['metadata'])->toBe(['donation_is_public' => 'true'])
        ->and($session['success_url'])->toBe(route(RoutesWebFront::FRONT_DONATE_SUCCESS))
        ->and($session['cancel_url'])->toBe(route(RoutesWebFront::FRONT_DONATE));
});

it('buys a single month of a one-off donation and keeps it private by default', function () {
    $product = donationCheckoutProduct($this->stripe, 'one_time');
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);
    $this->stripe->respond('get', '/v1/customers/cus_existing', ['id' => 'cus_existing', 'object' => 'customer']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), ['price_id' => $product->price_id])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');

    $session = $this->stripe->requestsTo('post', '/v1/checkout/sessions')[0];
    expect($session['line_items'])->toBe([['price' => 'price_one_time', 'quantity' => 1]])
        ->and($session['metadata'])->toBe(['donation_is_public' => 'false']);
});

it('redirects to a Stripe checkout for a subscription donation with the tier as the subscription', function () {
    $product = donationCheckoutProduct($this->stripe, 'recurring', tierName: 'Gold Tier');
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);
    $this->stripe->respond('get', '/v1/customers/cus_existing', ['id' => 'cus_existing', 'object' => 'customer']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), [
            'price_id' => $product->price_id,
            'is_public' => true,
        ])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');

    $session = $this->stripe->requestsTo('post', '/v1/checkout/sessions')[0];
    expect($session['mode'])->toBe('subscription')
        ->and($session['customer'])->toBe('cus_existing')
        ->and($session['line_items'])->toBe([['price' => 'price_recurring', 'quantity' => 1]])
        ->and($session['subscription_data']['metadata'])->toMatchArray([
            'donation_is_public' => 'true',
            'name' => 'Gold Tier',
        ])
        ->and($session)->not->toHaveKey('metadata')
        ->and($session['success_url'])->toBe(route(RoutesWebFront::FRONT_DONATE_SUCCESS))
        ->and($session['cancel_url'])->toBe(route(RoutesWebFront::FRONT_DONATE));
});

it('creates a Stripe customer for an account that does not have one yet', function () {
    $product = donationCheckoutProduct($this->stripe, 'one_time');
    $account = Account::factory()->create(['stripe_id' => null]);
    $this->stripe->respond('post', '/v1/customers', ['id' => 'cus_created', 'object' => 'customer']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), ['price_id' => $product->price_id])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');

    expect($account->fresh()->stripe_id)->toBe('cus_created')
        ->and($this->stripe->requestsTo('post', '/v1/checkout/sessions')[0]['customer'])->toBe('cus_created');
});

it('requires the donor to be logged in', function () {
    $this->from(route(RoutesWebFront::FRONT_DONATE))
        ->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), ['price_id' => 'price_one_time'])
        ->assertRedirect(route(RoutesWebFront::FRONT_DONATE));

    expect(session('errors')->first())->toBe('You must be logged-in to make a purchase')
        ->and($this->stripe->requestCount())->toBe(0);
});

it('validates the checkout request', function (array $payload, string $field, string $message) {
    $account = Account::factory()->create();

    $this->actingAs($account)
        ->from(route(RoutesWebFront::FRONT_DONATE))
        ->post(route(RoutesWebFront::FRONT_DONATIONS_CHECKOUT), $payload)
        ->assertRedirect(route(RoutesWebFront::FRONT_DONATE))
        ->assertSessionHasErrors([$field => $message]);

    expect($this->stripe->requestCount())->toBe(0);
})->with([
    'missing price' => [[], 'price_id', 'The price id field is required.'],
    'zero months' => [['price_id' => 'price_one_time', 'quantity' => 0], 'quantity', 'The quantity must be between 1 and 999.'],
    'too many months' => [['price_id' => 'price_one_time', 'quantity' => 1000], 'quantity', 'The quantity must be between 1 and 999.'],
    'non-numeric months' => [['price_id' => 'price_one_time', 'quantity' => 'many'], 'quantity', 'The quantity must be an integer.'],
    'non-boolean visibility' => [['price_id' => 'price_one_time', 'is_public' => 'maybe'], 'is_public', 'The is public field must be true or false.'],
]);
