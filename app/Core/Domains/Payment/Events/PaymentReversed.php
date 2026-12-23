<?php

namespace App\Core\Domains\Payment\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * All of the payment's money was returned to the customer.
 *
 * Dispatched inside the transaction that records it, so that a listener's changes are saved together with it.
 * Listeners must therefore not be queued.
 */
final class PaymentReversed
{
    use Dispatchable;

    public function __construct(
        public readonly Payment $payment,
    ) {}
}
