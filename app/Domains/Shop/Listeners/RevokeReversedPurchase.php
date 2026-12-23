<?php

namespace App\Domains\Shop\Listeners;

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Domains\Shop\UseCases\RevokePurchase;
use LogicException;

/**
 * Not queued, so that the perks are revoked in the same transaction that records the reversal.
 */
final class RevokeReversedPurchase
{
    public function __construct(
        private readonly RevokePurchase $revokePurchase,
    ) {}

    public function handle(PaymentReversed $event): void
    {
        $this->revokePurchase->execute($event->payment, match ($event->payment->reversal_reason) {
            PaymentReversalReason::REFUNDED => 'Payment refunded',
            PaymentReversalReason::DISPUTED => 'Payment disputed',
            null => throw new LogicException('A reversed payment must have a reason'),
        });
    }
}
