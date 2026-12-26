<?php

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\UseCases\GrantPerk;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ShopPurchase;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->travelTo('2026-05-10 12:00:00');
    $this->account = Account::factory()->create();
    $this->grant = fn (Perk $perk, ?int $months, int $quantity = 1): PerkGrant => app(GrantPerk::class)->execute(
        account: $this->account,
        perk: $perk,
        source: PerkGrantSource::STAFF,
        months: $months,
        quantity: $quantity,
    );
});

it('grants a perk from now and announces the change', function (?int $months, ?string $expiresAt) {
    $perk = Perk::factory()->create();
    Event::fake([EntitlementsChanged::class]);

    $grant = ($this->grant)($perk, $months)->refresh();

    expect($grant->account_id)->toBe($this->account->id)
        ->and($grant->perk_id)->toBe($perk->id)
        ->and($grant->starts_at->toDateTimeString())->toBe('2026-05-10 12:00:00')
        ->and($grant->expires_at?->toDateTimeString())->toBe($expiresAt);
    Event::assertDispatched(
        EntitlementsChanged::class,
        fn (EntitlementsChanged $event): bool => $event->accountId === $this->account->id,
    );
})->with([
    'timed' => [2, '2026-07-10 12:00:00'],
    'permanent' => [null, null],
]);

it('starts a renewal of an extending perk when the last grant ends', function () {
    $perk = Perk::factory()->create();
    ($this->grant)($perk, 1);
    ($this->grant)($perk, 1);

    $third = ($this->grant)($perk, 1);

    expect($third->starts_at->toDateTimeString())->toBe('2026-07-10 12:00:00')
        ->and($third->expires_at->toDateTimeString())->toBe('2026-08-10 12:00:00');
});

it('starts now when earlier grants do not cover the present', function (array $attributes) {
    $perk = Perk::factory()->create();
    PerkGrant::factory()->for($this->account)->for($perk)->create($attributes);

    expect(($this->grant)($perk, 1)->starts_at->toDateTimeString())->toBe('2026-05-10 12:00:00');
})->with([
    'expired' => [['starts_at' => '2026-04-10 11:00:00', 'expires_at' => '2026-05-10 11:00:00']],
    'revoked' => [['expires_at' => '2026-06-10 12:00:00', 'revoked_at' => '2026-05-10 11:00:00']],
]);

it('starts every grant of a stackable perk immediately', function () {
    $perk = Perk::factory()->stackable()->create();
    ($this->grant)($perk, 1);

    $second = ($this->grant)($perk, 1, 3);

    expect($second->starts_at->toDateTimeString())->toBe('2026-05-10 12:00:00')
        ->and($second->quantity)->toBe(3);
});

it('grants each perk once per purchase', function () {
    $perk = Perk::factory()->stackable()->create();
    $otherPerk = Perk::factory()->create();
    $purchase = ShopPurchase::factory()->for($this->account)->create();
    $grantForPurchase = fn (Perk $perk): PerkGrant => app(GrantPerk::class)->execute(
        account: $this->account,
        perk: $perk,
        source: PerkGrantSource::PURCHASE,
        months: null,
        purchase: $purchase,
    );
    $grant = $grantForPurchase($perk);

    $repeated = $grantForPurchase($perk);
    $grantForPurchase($otherPerk);

    expect($repeated->is($grant))->toBeTrue()
        ->and(PerkGrant::where('shop_purchase_id', $purchase->id)->pluck('perk_id')->all())
        ->toEqualCanonicalizing([$perk->id, $otherPerk->id]);
});

it('rejects an invalid grant without recording it', function (array $arguments) {
    expect(fn () => app(GrantPerk::class)->execute(...[
        'account' => $this->account,
        'perk' => Perk::factory()->create(),
        'source' => PerkGrantSource::STAFF,
        'months' => 1,
        ...$arguments,
    ]))->toThrow(InvalidArgumentException::class);

    $this->assertDatabaseCount(PerkGrant::tableName(), 0);
})->with([
    'no months' => [['months' => 0]],
    'no quantity' => [['quantity' => 0]],
    'several units of an extending perk' => [['quantity' => 2]],
    'purchase source without a purchase' => [['source' => PerkGrantSource::PURCHASE]],
]);
