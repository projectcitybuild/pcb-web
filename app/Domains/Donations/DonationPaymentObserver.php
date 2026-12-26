<?php

namespace App\Domains\Donations;

use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Models\Payment;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

/**
 * Runs after the commit, or the stats could be calculated and cached again without the change.
 */
final class DonationPaymentObserver implements ShouldHandleEventsAfterCommit
{
    /**
     * A payment changes when some or all of its money is returned.
     */
    public function updated(Payment $payment): void
    {
        Cache::forget(GetAnnualDonationStats::CACHE_KEY);
    }
}
