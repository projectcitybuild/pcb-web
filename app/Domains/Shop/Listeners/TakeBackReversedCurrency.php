<?php

namespace App\Domains\Shop\Listeners;

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Domains\Shop\UseCases\TakeBackCurrencyPayment;
use LogicException;

/**
 * Not queued, so that the currency is taken back in the same transaction that records the reversal.
 */
final class TakeBackReversedCurrency
{
    public function __construct(
        private readonly TakeBackCurrencyPayment $takeBackCurrencyPayment,
    ) {}

    public function handle(PaymentReversed $event): void
    {
        $this->takeBackCurrencyPayment->execute($event->payment, match ($event->payment->reversal_reason) {
            PaymentReversalReason::REFUNDED => 'Payment refunded',
            PaymentReversalReason::DISPUTED => 'Payment disputed',
            null => throw new LogicException('A reversed payment must have a reason'),
        });
    }
}
