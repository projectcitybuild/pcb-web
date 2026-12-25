<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Domains\Perks\UseCases\RevokePerk;
use App\Models\Account;
use App\Models\PerkGrant;
use App\Models\ShopPurchase;
use Illuminate\Support\Facades\DB;

final class RevokePurchase
{
    public function __construct(
        private readonly RevokePerk $revokePerk,
        private readonly CreditCurrency $creditCurrency,
    ) {}

    /**
     * Ends every perk of the purchase, and gives the currency back if it is a refund. Does nothing if the purchase was
     * already revoked.
     */
    public function execute(ShopPurchase $purchase, bool $isRefund, string $reason): void
    {
        DB::transaction(function () use ($purchase, $isRefund, $reason): void {
            // The same order of locks as when an item is bought
            $account = Account::whereKey($purchase->account_id)->lockForUpdate()->firstOrFail();
            $purchase = ShopPurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->revoked_at !== null) {
                return;
            }

            $purchase->update(['revoked_at' => now(), 'is_refunded' => $isRefund]);
            $purchase->perkGrants->each(fn (PerkGrant $grant) => $this->revokePerk->execute($grant, $reason));

            if ($isRefund) {
                $this->creditCurrency->execute($account, $purchase->price, new CurrencyEntry(
                    source: CurrencySource::PURCHASE_REFUND,
                    idempotencyKey: "purchase-refund:{$purchase->id}",
                    reference: $purchase,
                    reason: $reason,
                ));
            }
        });
    }
}
