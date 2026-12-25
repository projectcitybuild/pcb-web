<?php

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Domains\Shop\UseCases\BuyShopItem;
use App\Domains\Shop\UseCases\RevokePurchase;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\ShopItem;
use Illuminate\Support\Str;

it('ends the perks once, and gives the currency back only for a refund', function (bool $isRefund, int $balance) {
    $account = Account::factory()->create();
    app(CreditCurrency::class)->execute($account, 500, new CurrencyEntry(CurrencySource::PAYMENT, 'payment:test'));
    $item = ShopItem::factory()->create(['price' => 300]);
    $item->perks()->create(['perk_id' => Perk::factory()->create()->id]);
    $purchase = app(BuyShopItem::class)->execute($account, $item, 300, (string) Str::uuid());

    app(RevokePurchase::class)->execute($purchase, $isRefund, 'Staff decision');
    app(RevokePurchase::class)->execute($purchase, true, 'Staff decision');

    expect($account->fresh()->currency_balance)->toBe($balance)
        ->and(PerkGrant::sole()->revoke_reason)->toBe('Staff decision')
        ->and($purchase->fresh()->is_refunded)->toBe($isRefund);
})->with([
    'refund' => [true, 500],
    'without a refund' => [false, 200],
]);
