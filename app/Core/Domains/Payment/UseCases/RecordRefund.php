<?php

namespace App\Core\Domains\Payment\UseCases;

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Core\Domains\Payment\Events\PaymentReversed;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

final class RecordRefund
{
    /**
     * Records the total refunded so far. A partial refund only updates the amount, so that staff can decide whether
     * the customer keeps what they bought.
     */
    public function refunded(Payment $payment, int $refundedAmount, bool $isFullRefund): void
    {
        DB::transaction(function () use ($payment, $refundedAmount, $isFullRefund): void {
            $payment = $this->lock($payment);
            // Stripe does not guarantee that events arrive in order
            $payment->update(['refunded_amount' => max($payment->refunded_amount, $refundedAmount)]);

            if ($isFullRefund) {
                $this->reverse($payment, PaymentReversalReason::REFUNDED);
            }
        });
    }

    public function disputed(Payment $payment): void
    {
        DB::transaction(fn () => $this->reverse($this->lock($payment), PaymentReversalReason::DISPUTED));
    }

    /**
     * Serialises this with the payment's fulfilment, so that a payment cannot be reversed and fulfilled at once.
     */
    private function lock(Payment $payment): Payment
    {
        return Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
    }

    private function reverse(Payment $payment, PaymentReversalReason $reason): void
    {
        if ($payment->reversed_at !== null) {
            return;
        }

        $payment->update([
            'reversed_at' => now(),
            'reversal_reason' => $reason,
        ]);

        PaymentReversed::dispatch($payment);
    }
}
