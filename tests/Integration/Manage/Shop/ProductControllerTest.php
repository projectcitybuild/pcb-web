<?php

use App\Core\Domains\Payment\Data\ProductKind;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Perk;
use App\Models\StripeProduct;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeStripeHttpClient;
use Tests\Support\StaffAccountFactory;

uses(StaffAccountFactory::class);

beforeEach(function () {
    config(['inertia.ssr.enabled' => false, 'audit.console' => true]);
    $this->stripe = FakeStripeHttpClient::install();
    $this->editor = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_EDIT->value]);
    $this->perk = Perk::factory()->create(['name' => 'Night vision']);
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
function productForm(Perk $perk, array $overrides = []): array
{
    return [
        'price_id' => 'price_new',
        'name' => 'Night pack',
        'description' => null,
        'is_listed' => true,
        'perks' => [['perk_id' => $perk->id, 'duration_months' => 3]],
        ...$overrides,
    ];
}

it('creates a shop product with the price from Stripe', function () {
    fakeShopPrice($this->stripe);

    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm($this->perk))
        ->assertRedirect(route(RoutesWebAdmin::MANAGE_PRODUCTS_INDEX));

    $product = StripeProduct::sole();
    expect($product)
        ->kind->toBe(ProductKind::SHOP)
        ->product_id->toBe('prod_new')
        ->unit_amount->toBe(450)
        ->is_listed->toBeTrue();
    expect($product->perks()->sole())->perk_id->toBe($this->perk->id)->duration_months->toBe(3);
    expect($product->audits()->where('event', 'sync')->sole()->new_values)->toBe(['perks' => ['Night vision (3 months)']]);
});

it('rejects a Stripe price that cannot be sold', function (array $price, string $message) {
    fakeShopPrice($this->stripe, $price);

    $this->actingAs($this->editor)
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm($this->perk))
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
        ->post(route(RoutesWebAdmin::MANAGE_PRODUCTS_STORE), productForm($this->perk))
        ->assertSessionHasErrors(['price_id' => 'Stripe has no price with this ID.']);
});

it('updates a product but never its price', function () {
    $product = StripeProduct::factory()->shop()->create(['price_id' => 'price_old']);

    $this->actingAs($this->editor)
        ->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $product), productForm($this->perk, ['is_listed' => false]))
        ->assertSessionHasNoErrors();

    expect($product->fresh())
        ->name->toBe('Night pack')
        ->is_listed->toBeFalse()
        ->price_id->toBe('price_old');
    expect($this->stripe->requestCount())->toBe(0);
});

it('does not list or change donation products', function () {
    $donation = StripeProduct::factory()->create();

    $this->actingAs($this->editor)
        ->get(route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $donation))
        ->assertNotFound();
    $this->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $donation), productForm($this->perk))->assertNotFound();
});

it('forbids viewers from changing products', function () {
    $product = StripeProduct::factory()->shop()->create();
    $viewer = $this->createStaffAccountWithPermissions([WebManagePermission::SHOP_VIEW->value]);

    $this->actingAs($viewer)
        ->put(route(RoutesWebAdmin::MANAGE_PRODUCTS_UPDATE, $product), productForm($this->perk))
        ->assertForbidden();
});

it('renders the edit form with the product and its perks', function () {
    $product = StripeProduct::factory()->shop()->create();
    $product->perks()->create(['perk_id' => $this->perk->id]);

    $this->actingAs($this->editor)
        ->get(route(RoutesWebAdmin::MANAGE_PRODUCTS_EDIT, $product))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Products/ProductEdit')
            ->where('product.price', '$5.00')
            ->where('product.perks.0.duration_label', 'Permanent')
            ->where('perks', [['id' => $this->perk->id, 'name' => 'Night vision']])
        );
});
