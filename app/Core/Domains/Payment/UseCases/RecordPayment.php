<?php

namespace App\Core\Domains\Payment\UseCases;

use App\Core\Domains\Payment\Exceptions\InvalidPaymentException;
use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Cashier\Cashier;
use Money\Money;

final class RecordPayment
{
    /**
     * Returns the existing payment if one was already recorded for the Stripe reference, including when a
     * concurrent event wins the race to insert it.
     *
     * @param  array<string, string>  $metadata  Metadata set on the Stripe checkout session or subscription
     * @param  string|null  $paymentIntentId  Identifies the payment in later refund and dispute events
     */
    public function save(
        string $stripeReference,
        string $customerId,
        string $productId,
        string $priceId,
        Money $paidUnitAmount,
        Money $originalUnitAmount,
        int $unitQuantity,
        array $metadata = [],
        ?string $paymentIntentId = null,
    ): Payment {
        throw_if(
            $paidUnitAmount->isZero() || $paidUnitAmount->isNegative(),
            new InvalidPaymentException('Paid amount was zero or less'),
        );
        throw_if(
            $originalUnitAmount->isZero() || $originalUnitAmount->isNegative(),
            new InvalidPaymentException('Expected amount was zero or less'),
        );
        throw_if(
            $unitQuantity <= 0,
            new InvalidPaymentException('Quantity purchased was zero'),
        );

        $existingPayment = Payment::where('stripe_reference', $stripeReference)->first();
        if ($existingPayment !== null) {
            return $existingPayment;
        }

        $account = Cashier::findBillable($customerId);

        try {
            return Payment::create([
                'account_id' => $account?->getKey(),
                'stripe_reference' => $stripeReference,
                'stripe_product' => $productId,
                'stripe_price' => $priceId,
                'paid_currency' => $paidUnitAmount->getCurrency()->getCode(),
                'paid_unit_amount' => $paidUnitAmount->getAmount(),
                'original_currency' => $originalUnitAmount->getCurrency(),
                'original_unit_amount' => $originalUnitAmount->getAmount(),
                'unit_quantity' => $unitQuantity,
                'metadata' => $metadata === [] ? null : $metadata,
                'stripe_payment_intent' => $paymentIntentId,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if (! str_contains($exception->getMessage(), 'payments_stripe_reference_unique')) {
                throw $exception;
            }

            // A concurrent event committed the same Stripe reference after the lookup above.
            // A locking read is needed because the earlier plain SELECT fixed the transaction's snapshot.
            return Payment::where('stripe_reference', $stripeReference)->lockForUpdate()->firstOrFail();
        }
    }
}
