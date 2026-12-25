<?php

namespace App\Domains\Shop\Listeners;

use App\Core\Data\JobQueue;
use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Domains\Donations\Listeners\DonationListener;
use App\Domains\Shop\UseCases\CreditCurrencyPayment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Throwable;

/**
 * Handles payments for in-game currency. All others are donations.
 *
 * @see DonationListener
 */
final class CurrencyPaymentListener implements ShouldQueue
{
    public function viaQueue(): string
    {
        return JobQueue::CRITICAL->value;
    }

    public function __construct(
        private readonly CreditCurrencyPayment $creditCurrencyPayment,
        private readonly PaymentFulfilmentOutbox $paymentFulfilmentOutbox,
    ) {}

    public function shouldQueue(PaymentCreated $event): bool
    {
        return $event->payment->isForCurrency();
    }

    public function handle(PaymentCreated $event): void
    {
        $this->creditCurrencyPayment->execute($event->payment);

        $this->paymentFulfilmentOutbox->markFulfilled($event->payment->id);
    }

    /**
     * Runs once the queue has exhausted its retries. Reopens the payment in the outbox for redispatch.
     */
    public function failed(PaymentCreated $event, Throwable $exception): void
    {
        $this->paymentFulfilmentOutbox->markFulfilmentFailed($event->payment->id, $exception);
    }
}
