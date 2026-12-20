<?php

namespace App\Core\Domains\Payment\Listeners;

use App\Core\Data\JobQueue;
use App\Core\Domains\Idempotency\Data\EventOutcome;
use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\Payment\Data\PaymentType;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Core\Domains\Payment\UseCases\RecordPayment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Events\WebhookReceived;
use Money\Currency;
use Money\Money;
use Stripe\Checkout\Session;
use Stripe\Invoice;
use Stripe\StripeClient;

/**
 * Listens to Stripe webhook events and records any payments.
 *
 * Each event is recorded through EventIdempotency, so redelivered webhooks do not create duplicate payments.
 * Stripe API calls happen before the idempotent operation, so the database transaction stays free of network I/O.
 *
 * Each new payment also gets a pending fulfilment row in the same transaction. A PaymentCreated event
 * is then dispatched so that specific domains can fulfill the payment downstream.
 */
class StripeEventListener implements ShouldQueue
{
    public function viaQueue(): string
    {
        return JobQueue::CRITICAL->value;
    }

    public function __construct(
        private readonly StripeClient $stripeClient,
        private readonly RecordPayment $recordPayment,
        private readonly EventIdempotency $eventIdempotency,
        private readonly PaymentFulfilmentOutbox $paymentFulfilmentOutbox,
    ) {}

    public function handle(WebhookReceived $event): void
    {
        $type = $event->payload['type'];

        if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
            $this->checkoutSessionCompleted($event->payload);
        }
        if ($type === 'checkout.session.async_payment_failed') {
            $this->checkoutSessionAsyncPaymentFailed($event->payload);
        }
        if ($type === 'invoice.paid') {
            $this->invoicePaid($event->payload);
        }
    }

    /**
     * Handles one-time payments.
     *
     * Technically this handles subscriptions as well because we funnel everything
     * through Checkout initially. However, the `invoice.paid` event is sent for any
     * subscription payment (including the first), so there's no point handling
     * subscription logic here.
     *
     * Delayed payment methods complete the session as `unpaid`. These are recorded
     * once `checkout.session.async_payment_succeeded` arrives with a `paid` status.
     *
     * Only `paid` sessions are recorded. `no_payment_required` sessions (e.g. fully discounted)
     * received no money, so recording them at the catalogue price would overstate donations.
     */
    private function checkoutSessionCompleted(array $payload): void
    {
        Log::info('[webhook] '.$payload['type'], compact('payload'));

        $session = Session::constructFrom($payload['data']['object']);

        if ($session->payment_status !== 'paid') {
            return;
        }

        $lineItems = $this->stripeClient->checkout->sessions->allLineItems(
            id: $session->id,
            // Only 1 line item for a donation
            params: ['limit' => 1],
        );

        // Get the purchased items for the Checkout session.
        $lineItem = $lineItems->first();

        // Subscription payments will always have an `invoice.paid` event,
        // so handling it here is redundant
        $paymentType = PaymentType::fromString($lineItem->price->type);
        if ($paymentType->isSubscription()) {
            return;
        }

        // The price plan we created in Stripe for this purchased item
        $originalPrice = $this->stripeClient->prices->retrieve($lineItem->price->id);

        $this->recordPaymentOnce(
            payload: $payload,
            stripeReference: $session->id,
            customerId: $session->customer,
            lineItem: $lineItem,
            originalPrice: $originalPrice,
            metadata: isset($session->metadata) ? $session->metadata->toArray() : [],
        );
    }

    /**
     * A delayed payment failed to settle, so no payment is recorded and no perks are granted.
     */
    private function checkoutSessionAsyncPaymentFailed(array $payload): void
    {
        Log::warning('[webhook] checkout.session.async_payment_failed', compact('payload'));
    }

    /**
     * Handles subscription payments
     */
    private function invoicePaid(array $payload): void
    {
        Log::info('[webhook] invoice.paid', compact('payload'));

        $invoice = Invoice::constructFrom($payload['data']['object']);

        // Only 1 line item for a donation
        $lineItem = $invoice->lines->first();

        // The price plan we created in Stripe for this purchased item
        $originalPrice = $this->stripeClient->prices->retrieve($lineItem->price->id);

        $this->recordPaymentOnce(
            payload: $payload,
            stripeReference: $invoice->id,
            customerId: $invoice->customer,
            lineItem: $lineItem,
            originalPrice: $originalPrice,
            metadata: $this->subscriptionMetadata($invoice, $lineItem),
        );
    }

    /**
     * Stripe copies the subscription's metadata onto its invoice line. Newer API versions also expose it on the
     * invoice's parent, which is used if the line has none.
     *
     * @return array<string, string>
     */
    private function subscriptionMetadata(Invoice $invoice, object $lineItem): array
    {
        $lineMetadata = isset($lineItem->metadata) ? $lineItem->metadata->toArray() : [];
        if ($lineMetadata !== []) {
            return $lineMetadata;
        }
        if (! isset($invoice->parent->subscription_details->metadata)) {
            return [];
        }
        return $invoice->parent->subscription_details->metadata->toArray();
    }

    /**
     * Records the payment once per Stripe event. The payment and its pending fulfilment row are written in the
     * same transaction, and PaymentCreated is dispatched only after the commit so downstream listeners never see
     * a rolled-back payment.
     *
     * If the post-commit dispatch fails, the pending row remains and PaymentFulfilmentOutbox retries it.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $metadata  Metadata set on the Stripe checkout session or subscription
     */
    private function recordPaymentOnce(
        array $payload,
        string $stripeReference,
        string $customerId,
        object $lineItem,
        object $originalPrice,
        array $metadata,
    ): void {
        $this->eventIdempotency->execute(
            provider: 'stripe',
            scope: $payload['account'] ?? 'platform',
            eventType: $payload['type'],
            eventId: $payload['id'],
            payload: $payload,
            operation: function () use ($stripeReference, $customerId, $lineItem, $originalPrice, $metadata): EventOutcome {
                $payment = $this->recordPayment->save(
                    stripeReference: $stripeReference,
                    customerId: $customerId,
                    productId: $lineItem->price->product,
                    priceId: $lineItem->price->id,
                    paidUnitAmount: new Money($lineItem->price->unit_amount, new Currency($lineItem->price->currency)),
                    originalUnitAmount: new Money($originalPrice->unit_amount, new Currency($originalPrice->currency)),
                    unitQuantity: $lineItem->quantity,
                    metadata: $metadata,
                );

                $this->paymentFulfilmentOutbox->enqueue($payment);

                DB::afterCommit(fn () => $this->paymentFulfilmentOutbox->dispatch($payment->id));

                return new EventOutcome(body: ['payment_id' => $payment->id], status: 200);
            },
        );
    }
}
