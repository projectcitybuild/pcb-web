<?php

namespace App\Domains\Donations\UseCases;

use App\Domains\Donations\Data\AnnualDonations;
use App\Models\Donation;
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
            $amountThisYear += $donation->payment->amountKept();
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

    private function money(?int $dollars): Money
    {
        if ($dollars === null) {
            return Money::USD(0);
        }
        return Money::USD((int) round($dollars / 100));
    }
}
