<?php

namespace App\Domains\Donations\Listeners;

use App\Core\Data\JobQueue;
use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Domains\Donations\UseCases\BeginDonationCheckout;
use App\Domains\Donations\UseCases\ProcessDonation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

class DonationListener implements ShouldQueue
{
    public function viaQueue(): string
    {
        return JobQueue::CRITICAL->value;
    }

    public function __construct(
        private readonly ProcessDonation $processDonation,
        private readonly PaymentFulfilmentOutbox $paymentFulfilmentOutbox,
    ) {}

    /**
     * Payments for in-game currency are handled by the shop.
     */
    public function shouldQueue(PaymentCreated $event): bool
    {
        return ! $event->payment->isForCurrency();
    }

    public function handle(PaymentCreated $event): void
    {
        $payment = $event->payment;

        if ($payment->account === null) {
            Log::warning('Payment had no account to fulfill a donation', compact('event'));
        }
        $this->processDonation->execute(
            account: $payment->account,
            productId: $payment->stripe_product,
            priceId: $payment->stripe_price,
            paymentId: $payment->id,
            unitAmount: $payment->original_unit_amount,
            unitQuantity: $payment->unit_quantity,
            isPublic: ($payment->metadata[BeginDonationCheckout::METADATA_IS_PUBLIC] ?? null) === 'true',
        );

        $this->paymentFulfilmentOutbox->markFulfilled($payment->id);
    }

    /**
     * Runs once the queue has exhausted its retries. Reopens the payment in the outbox for redispatch.
     */
    public function failed(PaymentCreated $event, Throwable $exception): void
    {
        $this->paymentFulfilmentOutbox->markFulfilmentFailed($event->payment->id, $exception);
    }
}
