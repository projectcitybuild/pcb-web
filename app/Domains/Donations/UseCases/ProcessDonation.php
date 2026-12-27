<?php

namespace App\Domains\Donations\UseCases;

use App\Core\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Domains\Donations\Notifications\DonationPerkStartedNotification;
use App\Domains\Entitlements\UseCases\ChangeAccountRoles;
use App\Models\Account;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\Payment;
use App\Models\Role;
use App\Models\StripeProduct;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessDonation
{
    public function __construct(
        private readonly ChangeAccountRoles $changeAccountRoles,
    ) {}

    public function execute(
        ?Account $account,
        string $productId,
        string $priceId,
        int $paymentId,
        int $unitAmount,
        int $unitQuantity,
        bool $isPublic = false,
    ) {
        throw_if($unitAmount <= 0, new InvalidPaymentException('Amount paid was zero'));
        throw_if($unitQuantity <= 0, new InvalidPaymentException('Quantity purchased was zero'));

        DB::transaction(function () use ($account, $productId, $priceId, $paymentId, $unitAmount, $unitQuantity, $isPublic) {
            // Locks the payment so concurrent deliveries of the same payment, and its refund, are serialised
            $payment = Payment::whereKey($paymentId)->lockForUpdate()->firstOrFail();

            if ($payment->reversed_at !== null) {
                Log::info('Donation payment was reversed before it was processed', ['payment_id' => $paymentId]);
                return;
            }

            // Serialises perk fulfilment per account, so concurrent donations from different
            // payments cannot read the same perk state and overwrite each other's expiry.
            // Must run before any non-locking read in this transaction (see MySQL REPEATABLE READ).
            if ($account !== null) {
                Account::whereKey($account->id)->lockForUpdate()->firstOrFail();
            }

            if (Donation::where('payment_id', $paymentId)->exists()) {
                Log::info('Donation already processed for payment', ['payment_id' => $paymentId]);
                return;
            }

            $donation = Donation::create([
                'account_id' => $account?->id,
                'amount' => $unitAmount * $unitQuantity,
                'payment_id' => $paymentId,
                'is_public' => $isPublic,
            ]);

            $product = StripeProduct::where('product_id', $productId)
                ->where('price_id', $priceId)
                ->first();
            throw_if($product === null, 'StripeProduct ['.$productId.']['.$priceId.'] not found');

            if ($account === null) {
                Log::warning('Donation had no associated account', compact('donation'));
                return;
            }
            $this->fulfillDonation(
                account: $account,
                donation: $donation,
                product: $product,
                numberOfMonths: $unitQuantity,
            );
        });

        Cache::forget(GetAnnualDonationStats::CACHE_KEY);
    }

    private function fulfillDonation(
        Account $account,
        Donation $donation,
        StripeProduct $product,
        int $numberOfMonths,
    ) {
        $donorRole = Role::getDonorOrThrow();
        $this->changeAccountRoles->add($account, $donorRole);

        $donationTier = $product->donationTier;
        if ($donationTier === null) {
            return;
        }
        $existingPerk = DonationPerk::where('account_id', $account->id)
            ->where('donation_tier_id', $donationTier->id)
            ->where('is_active', true)
            ->whereNotNull('expires_at')
            ->orderBy('expires_at', 'desc')
            ->first();

        $expiryDate = $this->calculateExpiryDate(
            numberOfMonths: $numberOfMonths,
            existingPerk: $existingPerk,
        );

        if ($existingPerk !== null) {
            $existingPerk->expires_at = $expiryDate;
            $existingPerk->save();
        } else {
            DonationPerk::create([
                'donation_id' => $donation->id,
                'donation_tier_id' => $donationTier->id,
                'account_id' => $account->id,
                'is_active' => true,
                'expires_at' => $expiryDate,
            ]);
            $account->notify(
                (new DonationPerkStartedNotification($expiryDate))->afterCommit(),
            );
        }
    }

    /**
     * Calculates an expiry date `$numberOfMonths` into the future either from
     * now or from the given donation perk's expiry date. Whichever is furthest
     * into the future.
     *
     * This is to ensure the user gets their full duration of perks even if
     * they donated before their previous perks had expired.
     *
     * @param  int  $numberOfMonths  Number of months to add to the base date
     * @param  DonationPerk|null  $existingPerk  The user's latest DonationPerk
     * @return Carbon Expiry date
     */
    private function calculateExpiryDate(
        int $numberOfMonths,
        ?DonationPerk $existingPerk,
    ): Carbon {
        $now = now();
        $startDate = $existingPerk === null || $now->gte($existingPerk->expires_at)
            ? $now
            : Carbon::instance($existingPerk->expires_at);

        return $startDate->addMonths($numberOfMonths);
    }
}
