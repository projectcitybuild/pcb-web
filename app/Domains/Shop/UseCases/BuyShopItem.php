<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\Exceptions\InsufficientCurrencyException;
use App\Domains\Currency\UseCases\DebitCurrency;
use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\UseCases\GrantPerk;
use App\Domains\Shop\Data\ItemAvailability;
use App\Domains\Shop\Exceptions\ItemUnavailableException;
use App\Domains\Shop\Services\ItemAvailabilityChecker;
use App\Models\Account;
use App\Models\ShopItem;
use App\Models\ShopItemPerk;
use App\Models\ShopPurchase;
use Illuminate\Support\Facades\DB;

final class BuyShopItem
{
    public function __construct(
        private readonly ItemAvailabilityChecker $availabilityChecker,
        private readonly DebitCurrency $debitCurrency,
        private readonly GrantPerk $grantPerk,
    ) {}

    /**
     * Pays for the item with in-game currency and grants its perks. Either all of it happens or none of it.
     *
     * @param  int  $expectedPrice  The price that the buyer saw
     * @param  string  $idempotencyKey  A UUID. Repeating it returns the existing purchase, so a double click buys once
     *
     * @throws ItemUnavailableException
     * @throws InsufficientCurrencyException
     */
    public function execute(Account $account, ShopItem $item, int $expectedPrice, string $idempotencyKey): ShopPurchase
    {
        return DB::transaction(function () use ($account, $item, $expectedPrice, $idempotencyKey): ShopPurchase {
            // Serialises purchases per account, so that nobody can buy the same permanent item twice at once.
            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ).
            $account = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            $existing = ShopPurchase::where('account_id', $account->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing !== null) {
                return $existing;
            }

            $item = ShopItem::with('perks.perk')->findOrFail($item->id);
            $availability = $item->price === $expectedPrice
                ? $this->availabilityChecker->forItems($account, $item->newCollection([$item]))[$item->id]
                : ItemAvailability::PRICE_CHANGED;
            if ($availability !== ItemAvailability::AVAILABLE) {
                throw new ItemUnavailableException($availability);
            }

            $purchase = ShopPurchase::create([
                'account_id' => $account->id,
                'shop_item_id' => $item->id,
                'price' => $item->price,
                'idempotency_key' => $idempotencyKey,
            ]);
            $this->debitCurrency->execute($account, $item->price, new CurrencyEntry(
                source: CurrencySource::PURCHASE,
                idempotencyKey: "purchase:{$purchase->id}",
                reference: $purchase,
            ));
            $item->perks->each(fn (ShopItemPerk $itemPerk) => $this->grantPerk->execute(
                account: $account,
                perk: $itemPerk->perk,
                source: PerkGrantSource::PURCHASE,
                months: $itemPerk->duration_months,
                purchase: $purchase,
            ));

            return $purchase;
        });
    }
}
