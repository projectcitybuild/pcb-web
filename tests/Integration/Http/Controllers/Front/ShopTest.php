<?php

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Cosmetic;
use App\Models\MinecraftPlayer;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ShopItem;
use App\Models\ShopPurchase;
use App\Models\StripeProduct;
use Illuminate\Support\Str;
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

function shopItemFor(Perk $perk, array $attributes = []): ShopItem
{
    $item = ShopItem::factory()->create(['price' => 300, ...$attributes]);
    $item->perks()->create(['perk_id' => $perk->id]);

    return $item;
}

/**
 * @return array<string, mixed>
 */
function buyForm(ShopItem $item, array $overrides = []): array
{
    return ['shop_item_id' => $item->id, 'price' => $item->price, 'idempotency_key' => (string) Str::uuid(), ...$overrides];
}

function giveCurrency(Account $account, int $amount): void
{
    app(CreditCurrency::class)->execute($account, $amount, new CurrencyEntry(CurrencySource::PAYMENT, 'payment:test'));
}

it('shows only what is listed', function () {
    shopItemFor(Perk::factory()->create(['name' => 'Night vision']), ['name' => 'Night pack', 'price' => 1450]);
    shopItemFor(Perk::factory()->create(), ['name' => 'Hidden item', 'is_listed' => false]);
    StripeProduct::factory()->currencyPack()->create(['name' => 'Small pack', 'currency_amount' => 2500, 'unit_amount' => 450]);
    StripeProduct::factory()->currencyPack()->create(['name' => 'Hidden pack', 'is_listed' => false]);

    $this->get(route(RoutesWebFront::FRONT_SHOP))
        ->assertOk()
        ->assertSee(['Small pack', '2,500', '$4.50', 'Night pack', '1,450', 'Night vision', 'Log in to buy'])
        ->assertDontSee(['Hidden item', 'Hidden pack']);
});

it('still lets somebody check out after they bought many items', function () {
    $this->actingAs($this->account);
    foreach (range(1, 10) as $purchase) {
        $this->post(route(RoutesWebFront::FRONT_SHOP_BUY))->assertRedirect();
    }

    $this->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT))->assertRedirect();
});

it('shows the in-game currency of the logged-in account', function () {
    $account = Account::factory()->create(['currency_balance' => 1250]);

    $this->get(route(RoutesWebFront::FRONT_SHOP))->assertDontSee('In-game currency');
    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_SHOP))
        ->assertSeeInOrder(['In-game currency', '1,250']);
});

it('redirects to a Stripe checkout for one currency pack', function () {
    $pack = StripeProduct::factory()->currencyPack()->create();

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $pack->id])
        ->assertRedirect('https://checkout.stripe.test/c/pay/cs_test_checkout');

    $session = $this->stripe->requestsTo('post', '/v1/checkout/sessions')[0];
    expect($session['mode'])->toBe('payment')
        ->and($session['customer'])->toBe('cus_existing')
        ->and($session['line_items'])->toBe([['price' => $pack->price_id, 'quantity' => 1]])
        ->and($session['success_url'])->toBe(route(RoutesWebFront::FRONT_SHOP_SUCCESS));
});

it('refuses a checkout for products that are not currency for sale', function (Closure $product) {
    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $product()->id])
        ->assertNotFound();

    expect($this->stripe->requestCount())->toBe(0);
})->with([
    'hidden' => [fn () => StripeProduct::factory()->currencyPack()->create(['is_listed' => false])],
    'donation' => [fn () => StripeProduct::factory()->create()],
]);

it('requires the buyer to be logged in', function () {
    $pack = StripeProduct::factory()->currencyPack()->create();

    $this->post(route(RoutesWebFront::FRONT_SHOP_CHECKOUT), ['product_id' => $pack->id])->assertSessionHasErrors();
    $this->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm(shopItemFor(Perk::factory()->create())))->assertSessionHasErrors();

    expect($this->stripe->requestCount())->toBe(0);
    $this->assertDatabaseCount(ShopPurchase::tableName(), 0);
});

it('sells an item for exactly the whole balance, and only its own perk', function () {
    giveCurrency($this->account, 300);
    $perk = Perk::factory()->create();
    shopItemFor(Perk::factory()->create());

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm(shopItemFor($perk)))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route(RoutesWebFront::FRONT_SHOP));

    expect($this->account->fresh()->currency_balance)->toBe(0)
        ->and(PerkGrant::sole())->perk_id->toBe($perk->id)->account_id->toBe($this->account->id)->expires_at->toBeNull()
        ->and($this->stripe->requestCount())->toBe(0);
});

it('takes nothing and gives nothing if the balance is too low', function () {
    giveCurrency($this->account, 299);
    $item = shopItemFor(Perk::factory()->create());

    $this->actingAs($this->account->fresh())->get(route(RoutesWebFront::FRONT_SHOP))->assertSee('You need 1 more');
    $this->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm($item))->assertSessionHasErrors();

    expect($this->account->fresh()->currency_balance)->toBe(299);
    $this->assertDatabaseCount(ShopPurchase::tableName(), 0);
    $this->assertDatabaseCount(PerkGrant::tableName(), 0);
});

it('buys once if the same form is sent twice', function () {
    giveCurrency($this->account, 900);
    $form = buyForm(shopItemFor(Perk::factory()->stackable()->create()));

    $this->actingAs($this->account)->post(route(RoutesWebFront::FRONT_SHOP_BUY), $form);
    $this->post(route(RoutesWebFront::FRONT_SHOP_BUY), $form)->assertSessionHasNoErrors();

    expect($this->account->fresh()->currency_balance)->toBe(600);
    $this->assertDatabaseCount(PerkGrant::tableName(), 1);
});

it('refuses a price that is not the current one, and hidden items', function () {
    giveCurrency($this->account, 900);
    $hidden = shopItemFor(Perk::factory()->create(), ['is_listed' => false]);

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm(shopItemFor(Perk::factory()->create()), ['price' => 1]))
        ->assertSessionHasErrors();
    $this->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm($hidden))->assertNotFound();

    expect($this->account->fresh()->currency_balance)->toBe(900);
});

it('refuses a purchase that would add nothing', function (Closure $perk, array $grant, string $message) {
    giveCurrency($this->account, 900);
    $perk = $perk();
    $item = shopItemFor($perk);
    PerkGrant::factory()->for($this->account)->for($perk)->create($grant);

    $this->actingAs($this->account)->get(route(RoutesWebFront::FRONT_SHOP))->assertSee($message);
    $this->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm($item))->assertRedirect();

    expect(session('errors')->first())->toBe($message)
        ->and($this->account->fresh()->currency_balance)->toBe(900);
})->with([
    'permanent perk already owned' => [fn () => Perk::factory()->create(), [], 'You already own this'],
    'limit of a stackable perk reached' => [
        fn () => Perk::factory()->stackable()->create(['max_quantity' => 2]),
        ['quantity' => 2],
        'You already have the most you can buy',
    ],
]);

it('allows a purchase that adds time or amount, or replaces what was lost', function (Closure $perk, Closure $grant) {
    giveCurrency($this->account, 900);
    $perk = $perk();
    $item = shopItemFor($perk);
    PerkGrant::factory()->for($this->account)->for($perk)->create($grant());

    $this->actingAs($this->account)
        ->post(route(RoutesWebFront::FRONT_SHOP_BUY), buyForm($item))
        ->assertSessionHasNoErrors();

    expect($this->account->fresh()->currency_balance)->toBe(600);
})->with([
    'timed perk' => [fn () => Perk::factory()->create(), fn () => ['expires_at' => now()->addMonth()]],
    'revoked permanent perk' => [fn () => Perk::factory()->create(), fn () => ['revoked_at' => now()]],
    'stackable perk below its limit' => [fn () => Perk::factory()->stackable()->create(['max_quantity' => 2]), fn () => ['quantity' => 1]],
    'stackable perk without a limit' => [fn () => Perk::factory()->stackable()->create(), fn () => ['quantity' => 50]],
]);

it('groups items by the type of their cosmetic, with other perks last', function () {
    $hat = Perk::factory()->create();
    $hat->cosmetics()->attach(Cosmetic::where('key', 'hat.melon')->sole());
    $trail = Perk::factory()->create();
    $trail->cosmetics()->attach(Cosmetic::where('key', 'trail.flame')->sole());
    shopItemFor(Perk::factory()->create(), ['name' => 'A homes pack']);
    shopItemFor($hat, ['name' => 'B melon']);
    shopItemFor($trail, ['name' => 'C flame']);

    $sections = $this->get(route(RoutesWebFront::FRONT_SHOP))->assertOk()->viewData('sections');

    expect($sections->map->pluck('name')->toArray())
        ->toBe(['Walking trail' => ['C flame'], 'Hat' => ['B melon'], 'Other perks' => ['A homes pack']]);
});

it('gives the published look of cosmetics to the previews', function () {
    $published = Cosmetic::factory()->published('Party "hat"', ['item' => 'cake'])->create();
    $published->revisions()->create(['number' => 2, 'name' => 'Unfinished hat', 'schema_version' => 1, 'settings' => ['item' => 'glass']]);
    $draft = Cosmetic::factory()->create();
    $draft->revisions()->create(['number' => 1, 'name' => 'Secret hat', 'schema_version' => 1, 'settings' => ['item' => 'glass']]);
    $perk = Perk::factory()->create();
    $perk->cosmetics()->attach([$published->id, $draft->id]);
    shopItemFor($perk);

    $response = $this->get(route(RoutesWebFront::FRONT_SHOP))->assertOk()->assertDontSee(['Unfinished hat', 'Secret hat']);

    preg_match_all('/data-cosmetic="([^"]*)"/', $response->getContent(), $matches);
    expect(array_map(fn (string $json): array => json_decode(html_entity_decode($json, ENT_QUOTES), associative: true), $matches[1]))
        ->toBe([['slot' => 'hat', 'name' => 'Party "hat"', 'settings' => ['item' => 'cake']]]);
});

it('gives the previews the linked player of the visitor', function () {
    shopItemFor(Perk::factory()->create());
    $player = MinecraftPlayer::factory()->for($this->account)->create();
    $url = route(RoutesWebFront::FRONT_SHOP);

    $this->get($url)->assertOk()->assertDontSee('data-player-uuid', false);
    $this->actingAs(Account::factory()->create())->get($url)->assertOk()->assertDontSee('data-player-uuid', false);
    $this->actingAs($this->account)->get($url)->assertOk()->assertSee('data-player-uuid="'.$player->uuid.'"', false);
});
