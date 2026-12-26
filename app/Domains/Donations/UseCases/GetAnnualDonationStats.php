<?php

namespace App\Domains\Donations\UseCases;

use App\Domains\Donations\Data\AnnualDonations;
use App\Models\Donation;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Money\Money;

class GetAnnualDonationStats
{
    const CACHE_KEY = 'donation_annual_stats';

    public function get(): AnnualDonations
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => $this->calculate());
    }

    private function calculate(): AnnualDonations
    {
        $now = now();
        $donations = Donation::with('payment')
            ->whereHas('payment', fn (Builder $query) => $query->whereNull('reversed_at'))
            ->whereYear('created_at', $now->year)
            ->get();

        $amountThisYear = 0;

        foreach ($donations as $donation) {
            $amountThisYear += $this->amountKept($donation->payment);
        }

        $targetAmount = config('donations.target_funding') * 100;
        $moneyRemaining = $this->money(max(0, $targetAmount - $amountThisYear));
        $moneyThisYear = $this->money($amountThisYear);

        return new AnnualDonations(
            fundingGoalAmount: (int) $this->money($targetAmount)->getAmount(),
            remainingAmountToReachGoal: (int) $moneyRemaining->getAmount(),
            amountRaisedThisYear: (int) $moneyThisYear->getAmount(),
            donationCountThisYear: $donations->count(),
        );
    }

    /**
     * The amount without what was refunded. Refunds are in the currency that the customer paid, which can differ from
     * the currency of the original amount, so the same share is taken off.
     */
    private function amountKept(Payment $payment): int
    {
        $originalAmount = $payment->original_unit_amount * $payment->unit_quantity;
        $paidAmount = $payment->paid_unit_amount * $payment->unit_quantity;

        if ($paidAmount <= 0) {
            return $originalAmount;
        }

        $refundedShare = min(1, $payment->refunded_amount / $paidAmount);

        return (int) round($originalAmount * (1 - $refundedShare));
    }

    private function money(?int $dollars): Money
    {
        if ($dollars === null) {
            return Money::USD(0);
        }
        return Money::USD((int) round($dollars / 100));
    }
}
