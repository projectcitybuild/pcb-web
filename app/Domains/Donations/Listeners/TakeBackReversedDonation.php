<?php

namespace App\Domains\Donations\Listeners;

use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Domains\Donations\UseCases\TakeBackDonorPerks;

/**
 * Not queued, so that the perks are taken back in the same transaction that records the reversal.
 */
final class TakeBackReversedDonation
{
    public function __construct(
        private readonly TakeBackDonorPerks $takeBackDonorPerks,
    ) {}

    public function handle(PaymentReversed $event): void
    {
        $this->takeBackDonorPerks->execute($event->payment);
    }
}
