<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\Data\PerkStacking;
use App\Domains\Perks\UseCases\GrantPerk;
use App\Models\Account;
use App\Models\Payment;
use App\Models\ProductPerk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class FulfilPurchase
{
    public function __construct(
        private readonly GrantPerk $grantPerk,
    ) {}

    /**
     * Grants the perks of the product that was paid for. Repeating the call for the same payment does nothing.
     *
     * The perks are granted even if the account reached a limit after checkout, because it has already paid.
     */
    public function execute(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            // Serialises this with a refund of the payment
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->reversed_at !== null) {
                Log::info('Purchase was reversed before it was fulfilled', ['payment_id' => $payment->id]);

                return;
            }

            throw_if($payment->account_id === null, "Payment [{$payment->id}] has no account to grant perks to");

            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ)
            $account = Account::whereKey($payment->account_id)->lockForUpdate()->firstOrFail();

            $product = $payment->stripeProduct();
            throw_if($product === null, "Payment [{$payment->id}] has no matching product");

            $product->perks()->with('perk')->get()->each(
                fn (ProductPerk $productPerk) => $this->grant($account, $productPerk, $payment),
            );
        });
    }

    /**
     * Buying several units adds amount to a stackable perk, and time to any other perk.
     */
    private function grant(Account $account, ProductPerk $productPerk, Payment $payment): void
    {
        $isStackable = $productPerk->perk->stacking === PerkStacking::STACK;
        $months = $productPerk->duration_months;

        $this->grantPerk->execute(
            account: $account,
            perk: $productPerk->perk,
            source: PerkGrantSource::PAYMENT,
            months: $isStackable || $months === null ? $months : $months * $payment->unit_quantity,
            quantity: $isStackable ? $payment->unit_quantity : 1,
            payment: $payment,
        );
    }
}
