<?php

namespace App\Domains\Donations\UseCases;

use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class TakeBackDonorPerks
{
    /**
     * Takes back the months of donor perks that were bought with a payment whose money was returned. Months from other
     * donations stay. If none are left, ExpireDonorPerks ends the perks like any others that ran out.
     */
    public function execute(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            // Serialises this with the fulfilment of the payment
            Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Locking reads also see changes committed after this transaction's snapshot was taken
            $donation = Donation::where('payment_id', $payment->id)->lockForUpdate()->first();
            $donationTierId = $payment->stripeProduct()?->donation_tier_id;
            if ($donation?->account_id === null || $donationTierId === null) {
                return;
            }

            // Serialises this with other donations of the account, which can extend the same perk
            Account::whereKey($donation->account_id)->lockForUpdate()->firstOrFail();

            $perk = DonationPerk::where('account_id', $donation->account_id)
                ->where('donation_tier_id', $donationTierId)
                ->where('is_active', true)
                ->whereNotNull('expires_at')
                // A perk that started after this donation has none of its months
                ->where(fn (Builder $query) => $query
                    ->where('donation_id', $donation->id)
                    ->orWhere('created_at', '<=', $donation->created_at))
                ->orderByDesc('expires_at')
                ->lockForUpdate()
                ->first();
            if ($perk === null) {
                return;
            }

            $perk->expires_at = $perk->expires_at->copy()->subMonths($payment->unit_quantity);
            $perk->save();
        });
    }
}
