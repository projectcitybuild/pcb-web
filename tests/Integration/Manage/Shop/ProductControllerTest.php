<?php

use App\Core\Domains\Payment\Data\ProductKind;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\StripeProduct;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false, 'audit.console' => true]);
    $this->stripe = FakeStripeHttpClient::install();
    $this->editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);
});

afterEach(function () {
    FakeStripeHttpClient::uninstall();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function fakeShopPrice(FakeStripeHttpClient $stripe, array $overrides = []): void
{
    $stripe->respond('get', '/v1/prices/price_new', [
        'id' => 'price_new',
        'object' => 'price',
        'product' => 'prod_new',
        'unit_amount' => 450,
        'currency' => 'usd',
        'type' => 'one_time',
        'active' => true,
        ...$overrides,
    ]);
}

/**
 * @return array<string, mixed>
 */
function productForm(array $overrides = []): array
{
    return [
        'price_id' => 'price_new',
        'currency_amount' => 450,
        'name' => 'Small pack',
        'description' => null,
        'is_listed' => true,
        ...$overrides,
    ];
}

it('creates a currency pack with the price from Stripe', function () {
    fakeShopPrice($this->stripe);

    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm())
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX));

    $product = StripeProduct::sole();
    expect($product)
        ->kind->toBe(ProductKind::CURRENCY)
        ->product_id->toBe('prod_new')
        ->unit_amount->toBe(450)
        ->currency_amount->toBe(450)
        ->is_listed->toBeTrue();
});

it('rejects a Stripe price that cannot be sold', function (array $price, string $message) {
    fakeShopPrice($this->stripe, $price);

    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm())
        ->assertSessionHasErrors(['price_id' => $message]);

    $this->assertDatabaseCount(StripeProduct::tableName(), 0);
})->with([
    'subscription' => [['type' => 'recurring'], 'The price must be a one-off price, not a subscription.'],
    'archived' => [['active' => false], 'The price is archived in Stripe.'],
    'customer chooses the amount' => [['unit_amount' => null], 'The price must have a fixed amount above zero.'],
]);

it('rejects a price that Stripe does not have', function () {
    $this->stripe->respond('get', '/v1/prices/price_new', ['error' => ['type' => 'invalid_request_error', 'message' => 'No such price']], 404);

    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm())
        ->assertSessionHasErrors(['price_id' => 'Stripe has no price with this ID.']);
});

it('updates a pack but never its price or amount', function () {
    $product = StripeProduct::factory()->currencyPack()->create(['price_id' => 'price_old']);

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $product), productForm(['is_listed' => false]))
        ->assertSessionHasNoErrors();

    expect($product->fresh())
        ->name->toBe('Small pack')
        ->is_listed->toBeFalse()
        ->currency_amount->toBe(500)
        ->price_id->toBe('price_old');
    expect($this->stripe->requestCount())->toBe(0);
});

it('does not list or change donation products', function () {
    $donation = StripeProduct::factory()->create();

    $this->actingAs($this->editor)
        ->get(route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $donation))
        ->assertNotFound();
    $this->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $donation), productForm())->assertNotFound();
});

it('forbids viewers from changing products', function () {
    $product = StripeProduct::factory()->currencyPack()->create();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $product), productForm())
        ->assertForbidden();
});
