<?php

use App\Domains\Shop\UseCases\FulfilPurchase;
use App\Models\Account;
use App\Models\Payment;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\StripeProduct;

beforeEach(function () {
    $this->travelTo('2026-03-15 12:00:00');
    $this->product = StripeProduct::factory()->shop()->create();
});

function shopPayment(StripeProduct $product, array $attributes = []): Payment
{
    return Payment::factory()
        ->for(Account::factory())
        ->product($product)
        ->create(['unit_quantity' => 1, ...$attributes]);
}

it('grants every perk of a bundle once, however often it runs', function () {
    $this->product->perks()->createMany([
        ['perk_id' => Perk::factory()->create()->id, 'duration_months' => 1],
        ['perk_id' => Perk::factory()->stackable()->create()->id, 'duration_months' => null],
    ]);
    $payment = shopPayment($this->product);

    app(FulfilPurchase::class)->execute($payment);
    app(FulfilPurchase::class)->execute($payment);

    expect(PerkGrant::orderBy('perk_id')->get()->map(fn (PerkGrant $grant) => $grant->expires_at?->toDateString())->all())
        ->toBe(['2026-04-15', null]);
});

it('adds amount to a stackable perk and time to any other when several units are bought', function () {
    $extending = Perk::factory()->create();
    $stackable = Perk::factory()->stackable()->create();
    $this->product->perks()->createMany([
        ['perk_id' => $extending->id, 'duration_months' => 2],
        ['perk_id' => $stackable->id, 'duration_months' => 2],
    ]);

    app(FulfilPurchase::class)->execute(shopPayment($this->product, ['unit_quantity' => 3]));

    expect($extending->grants()->sole())
        ->quantity->toBe(1)
        ->expires_at->toDateString()->toBe('2026-09-15');
    expect($stackable->grants()->sole())
        ->quantity->toBe(3)
        ->expires_at->toDateString()->toBe('2026-05-15');
});

it('grants nothing if the payment was reversed first', function () {
    $this->product->perks()->create(['perk_id' => Perk::factory()->create()->id]);

    app(FulfilPurchase::class)->execute(shopPayment($this->product, ['reversed_at' => now()]));

    $this->assertDatabaseCount(PerkGrant::tableName(), 0);
});

it('fails for a payment without an account, so that it stays unfulfilled', function () {
    $payment = shopPayment($this->product, ['account_id' => null]);

    expect(fn () => app(FulfilPurchase::class)->execute($payment))->toThrow(RuntimeException::class, 'has no account');
});
