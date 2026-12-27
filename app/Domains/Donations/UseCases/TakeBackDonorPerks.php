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
     * donations stay, even if the returned months were already used. If none are left, ExpireDonorPerks ends the perks like any others that ran out.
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

            $expiresAt = $perk->expires_at->copy()->subMonths($payment->unit_quantity);

            // Months run in the order they were bought, so months bought later can be used from now at the earliest
            $laterMonths = $this->monthsBoughtAfter($donation, $donationTierId);
            if ($laterMonths > 0) {
                $expiresAt = $expiresAt->max(now()->addMonths($laterMonths)->min($perk->expires_at));
            }

            $perk->expires_at = $expiresAt;
            $perk->save();
        });
    }

    /**
     * The months of the same tier that the account bought after the donation, without those whose money was returned.
     */
    private function monthsBoughtAfter(Donation $donation, int $donationTierId): int
    {
        $paymentIds = Donation::where('account_id', $donation->account_id)
            ->where('id', '>', $donation->id)
            ->whereNotNull('payment_id')
            ->lockForUpdate()
            ->pluck('payment_id');

        return (int) Payment::whereKey($paymentIds)
            ->whereNull('reversed_at')
            ->lockForUpdate()
            ->get()
            ->filter(fn (Payment $payment): bool => $payment->stripeProduct()?->donation_tier_id === $donationTierId)
            ->sum('unit_quantity');
    }
}
