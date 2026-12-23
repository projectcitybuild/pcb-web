<?php

namespace App\Domains\Shop\Listeners;

use App\Core\Data\JobQueue;
use App\Core\Domains\Payment\Events\PaymentCreated;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Domains\Donations\Listeners\DonationListener;
use App\Domains\Shop\UseCases\FulfilPurchase;
use Illuminate\Contracts\Queue\ShouldQueue;
use Throwable;

/**
 * Handles payments for shop products. All others are donations.
 *
 * @see DonationListener
 */
final class ShopPaymentListener implements ShouldQueue
{
    public function viaQueue(): string
    {
        return JobQueue::CRITICAL->value;
    }

    public function __construct(
        private readonly FulfilPurchase $fulfilPurchase,
        private readonly PaymentFulfilmentOutbox $paymentFulfilmentOutbox,
    ) {}

    public function shouldQueue(PaymentCreated $event): bool
    {
        return $event->payment->isForShop();
    }

    public function handle(PaymentCreated $event): void
    {
        $this->fulfilPurchase->execute($event->payment);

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
