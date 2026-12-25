<?php

namespace App\Domains\Shop\UseCases;

use App\Domains\Currency\Data\CurrencyEntry;
use App\Domains\Currency\Data\CurrencySource;
use App\Domains\Currency\UseCases\CreditCurrency;
use App\Models\Account;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class CreditCurrencyPayment
{
    public function __construct(
        private readonly CreditCurrency $creditCurrency,
    ) {}

    /**
     * Gives the buyer the currency that was paid for. Repeating the call for the same payment does nothing.
     */
    public function execute(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            // Serialises this with a refund of the payment
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->reversed_at !== null) {
                Log::info('Currency payment was reversed before it was credited', ['payment_id' => $payment->id]);

                return;
            }

            throw_if($payment->account_id === null, "Payment [{$payment->id}] has no account to give currency to");

            $amount = $payment->stripeProduct()?->currency_amount;
            throw_if($amount === null, "Payment [{$payment->id}] has no matching currency pack");

            $this->creditCurrency->execute(
                account: Account::findOrFail($payment->account_id),
                amount: $amount * $payment->unit_quantity,
                entry: new CurrencyEntry(
                    source: CurrencySource::PAYMENT,
                    idempotencyKey: "payment:{$payment->id}",
                    reference: $payment,
                ),
            );
        });
    }
}
