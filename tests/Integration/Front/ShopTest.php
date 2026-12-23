<?php

use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\StripeProduct;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->stripe = FakeStripeHttpClient::install();
    $this->stripe->respond('post', '/v1/checkout/sessions', [
        'id' => 'cs_test_checkout',
        'object' => 'checkout.session',
        'url' => 'https://checkout.stripe.test/c/pay/cs_test_checkout',
    ]);
    $this->stripe->respond('get', '/v1/customers/cus_existing', ['id' => 'cus_existing', 'object' => 'customer']);
    $this->account = Account::factory()->create(['stripe_id' => 'cus_existing']);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

function shopProductFor(Perk $perk, array $attributes = []): StripeProduct
{
    $product = StripeProduct::factory()->shop()->create($attributes);
    $product->perks()->create(['perk_id' => $perk->id]);

    return $product;
}

it('shows only listed shop products', function () {
    shopProductFor(Perk::factory()->create(['name' => 'Night vision']), ['name' => 'Night pack', 'unit_amount' => 450]);
    shopProductFor(Perk::factory()->create(), ['name' => 'Hidden pack', 'is_listed' => false]);

    $this->get(route(RoutesWebFront::FRONT_SHOP))
        ->assertOk()
        ->assertSee(['Night pack', '$4.50', 'Night vision', 'Log in to buy'])
        ->assertDontSee('Hidden pack');
});

it('shows the in-game currency of the logged-in account', function () {
    $account = Account::factory()->create(['currency_balance' => 1250]);

    $this->get(route(RoutesWebFront::FRONT_SHOP))->assertDontSee('In-game currency');
    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_SHOP))
        ->assertSeeInOrder(['In-game currency', '1,250']);
});

it('redirects to a Stripe checkout for one unit of the product', function () {
    $product = shopProductFor(Perk::factory()->create());

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product->id])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');

    $session = $this->stripe->requestsTo('post', '/v1/checkout/sessions')[0];
    expect($session['mode'])->toBe('payment')
        ->and($session['customer'])->toBe('cus_existing')
        ->and($session['line_items'])->toBe([['price' => $product->price_id, 'quantity' => 1]])
        ->and($session['success_url'])->toBe(route(RoutesWebFront::FRONT_SHOP_SUCCESS));
});

it('refuses products that are not for sale in the shop', function (Closure $product) {
    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product()->id])
        ->assertNotFound();

    expect($this->stripe->requestCount())->toBe(0);
})->with([
    'hidden' => [fn () => StripeProduct::factory()->shop()->create(['is_listed' => false])],
    'donation' => [fn () => StripeProduct::factory()->create()],
]);

it('requires the buyer to be logged in', function () {
    $product = shopProductFor(Perk::factory()->create());

    $this->from(route(RoutesWebFront::FRONT_SHOP))
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product->id])
        ->assertRedirect(route(RoutesWebFront::FRONT_SHOP));

    expect(session('errors')->first())->toBe('You must be logged-in to make a purchase')
        ->and($this->stripe->requestCount())->toBe(0);
});

it('refuses a purchase that would add nothing', function (Closure $perk, array $grant, string $message) {
    $perk = $perk();
    $product = shopProductFor($perk);
    PerkGrant::factory()->for($this->account)->for($perk)->create($grant);

    $this->actingAs($this->account)->get(route(RoutesWebFront::FRONT_SHOP))->assertSee($message);
    $this->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product->id])->assertRedirect();

    expect(session('errors')->first())->toBe($message)
        ->and($this->stripe->requestCount())->toBe(0);
})->with([
    'permanent perk already owned' => [fn () => Perk::factory()->create(), [], 'You already own this'],
    'limit of a stackable perk reached' => [
        fn () => Perk::factory()->stackable()->create(['max_quantity' => 2]),
        ['quantity' => 2],
        'You already have the most you can buy',
    ],
]);

it('allows a purchase that adds time or amount, or replaces what was lost', function (Closure $perk, Closure $grant) {
    $perk = $perk();
    $product = shopProductFor($perk);
    PerkGrant::factory()->for($this->account)->for($perk)->create($grant());

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product->id])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');
})->with([
    'timed perk' => [fn () => Perk::factory()->create(), fn () => ['expires_at' => now()->addMonth()]],
    'revoked permanent perk' => [fn () => Perk::factory()->create(), fn () => ['revoked_at' => now()]],
    'stackable perk below its limit' => [fn () => Perk::factory()->stackable()->create(['max_quantity' => 2]), fn () => ['quantity' => 1]],
    'stackable perk without a limit' => [fn () => Perk::factory()->stackable()->create(), fn () => ['quantity' => 50]],
]);
