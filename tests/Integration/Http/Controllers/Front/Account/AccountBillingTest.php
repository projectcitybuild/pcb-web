<?php

namespace Tests\Integration\Http\Controllers\Front\Account;

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
    $this->stripe->respond('post', '/v1/billing_portal/sessions', [
        'id' => 'bps_test',
        'object' => 'billing_portal.session',
        'url' => 'https://billing.stripe.test/p/session/bps_test',
    ]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

it('redirects a Stripe customer to their billing portal', function () {
    $account = Account::factory()->create(['stripe_id' => 'cus_existing']);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING))
        ->assertRedirect('https://billing.stripe.test/p/session/bps_test');

    expect($this->stripe->requestsTo('post', '/v1/billing_portal/sessions'))->toBe([[
        'customer' => 'cus_existing',
        'return_url' => route(RoutesWebFront::FRONT_ACCOUNT_PROFILE),
    ]])
        ->and($this->stripe->requestsTo('post', '/v1/customers'))->toBe([]);
});

it('creates a Stripe customer before opening the billing portal for an account without one', function () {
    $account = Account::factory()->create(['stripe_id' => null]);
    $this->stripe->respond('post', '/v1/customers', ['id' => 'cus_created', 'object' => 'customer']);

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING))
        ->assertRedirect('https://billing.stripe.test/p/session/bps_test');

    expect($account->fresh()->stripe_id)->toBe('cus_created')
        ->and($this->stripe->requestsTo('post', '/v1/billing_portal/sessions')[0]['customer'])->toBe('cus_created');
});

it('requires a logged-in account', function () {
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));

    expect($this->stripe->requestCount())->toBe(0);
});
