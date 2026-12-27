<?php

namespace App\Core\Domains\Payment\Listeners;

use App\Core\Data\JobQueue;
use App\Core\Domains\Idempotency\Data\EventOutcome;
use App\Core\Domains\Idempotency\EventIdempotency;
use App\Core\Domains\Payment\Data\PaymentType;
use App\Core\Domains\Payment\Services\PaymentFulfilmentOutbox;
use App\Core\Domains\Payment\UseCases\RecordPayment;
use App\Core\Domains\Payment\UseCases\RecordRefund;
use App\Models\Payment;
use Closure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Events\WebhookReceived;
use Money\Currency;
use Money\Money;
use Stripe\Checkout\Session;
use Stripe\Invoice;
use Stripe\InvoiceLineItem;
use Stripe\Price;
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
        private readonly RecordRefund $recordRefund,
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
        if ($type === 'charge.refunded') {
            $this->chargeRefunded($event->payload);
        }
        if ($type === 'charge.dispute.funds_withdrawn') {
            $this->disputeFundsWithdrawn($event->payload);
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
            paymentIntentId: $session->payment_intent ?? null,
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

        /**
         * Only 1 line item for a donation. API versions before 2025-03-31 send its price, which the SDK no longer lists.
         *
         * @var InvoiceLineItem&object{price: Price} $lineItem
         */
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
            // API versions from 2025-03-31 no longer send this, so refunds of these invoices would not be matched
            paymentIntentId: $payload['data']['object']['payment_intent'] ?? null,
        );
    }

    /**
     * Sent for every refund of a charge, with the total refunded so far. `refunded` is true once nothing is left.
     */
    private function chargeRefunded(array $payload): void
    {
        Log::info('[webhook] charge.refunded', compact('payload'));

        $charge = $payload['data']['object'];

        $this->updatePaymentOnce($payload, fn (Payment $payment) => $this->recordRefund->refunded(
            payment: $payment,
            refundedAmount: $charge['amount_refunded'],
            isFullRefund: $charge['refunded'],
        ));
    }

    /**
     * Sent once the bank takes the money back. An inquiry that has not become a dispute never gets this far.
     */
    private function disputeFundsWithdrawn(array $payload): void
    {
        Log::warning('[webhook] charge.dispute.funds_withdrawn', compact('payload'));

        $this->updatePaymentOnce($payload, fn (Payment $payment) => $this->recordRefund->disputed($payment));
    }

    /**
     * Updates the payment that a charge or dispute belongs to, once per Stripe event.
     *
     * Payments from before their payment intent was stored have no match, so they are only logged.
     * No receipt is kept for those, so the event can be sent again from Stripe.
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(Payment): void  $update
     */
    private function updatePaymentOnce(array $payload, Closure $update): void
    {
        $paymentIntentId = $payload['data']['object']['payment_intent'] ?? null;
        $payment = $paymentIntentId === null
            ? null
            : Payment::where('stripe_payment_intent', $paymentIntentId)->first();

        if ($payment === null) {
            Log::warning('No payment found for Stripe event', [
                'event_id' => $payload['id'],
                'payment_intent' => $paymentIntentId,
            ]);

            return;
        }

        $this->eventIdempotency->execute(
            provider: 'stripe',
            scope: $payload['account'] ?? 'platform',
            eventType: $payload['type'],
            eventId: $payload['id'],
            payload: $payload,
            operation: function () use ($payment, $update): EventOutcome {
                $update($payment);

                return new EventOutcome(body: ['payment_id' => $payment->id], status: 200);
            },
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
        ?string $paymentIntentId = null,
    ): void {
        $this->eventIdempotency->execute(
            provider: 'stripe',
            scope: $payload['account'] ?? 'platform',
            eventType: $payload['type'],
            eventId: $payload['id'],
            payload: $payload,
            operation: function () use ($stripeReference, $customerId, $lineItem, $originalPrice, $metadata, $paymentIntentId): EventOutcome {
                $payment = $this->recordPayment->save(
                    stripeReference: $stripeReference,
                    customerId: $customerId,
                    productId: $lineItem->price->product,
                    priceId: $lineItem->price->id,
                    paidUnitAmount: new Money($lineItem->price->unit_amount, new Currency($lineItem->price->currency)),
                    originalUnitAmount: new Money($originalPrice->unit_amount, new Currency($originalPrice->currency)),
                    unitQuantity: $lineItem->quantity,
                    metadata: $metadata,
                    paymentIntentId: $paymentIntentId,
                );

                $this->paymentFulfilmentOutbox->enqueue($payment);

                DB::afterCommit(fn () => $this->paymentFulfilmentOutbox->dispatch($payment->id));

                return new EventOutcome(body: ['payment_id' => $payment->id], status: 200);
            },
        );
    }
}
