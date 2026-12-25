<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Domains\Currency\Data\CurrencySource;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminCurrencyPaymentData extends Data
{
    /**
     * @param  int|null  $currency_amount  What the account received, if anything
     * @param  string  $payment_status  paid, partially_refunded, refunded or disputed
     * @param  string  $currency_status  pending, credited or reversed
     */
    public function __construct(
        public int $id,
        public ?int $account_id,
        public ?string $account_username,
        public string $product_name,
        public ?int $currency_amount,
        public string $amount_paid,
        public ?string $amount_refunded,
        public string $payment_status,
        public string $currency_status,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
    ) {}

    public static function fromModel(Payment $payment, string $productName): self
    {
        $credit = $payment->currencyTransactions->firstWhere('source', CurrencySource::PAYMENT);

        return new self(
            id: $payment->id,
            account_id: $payment->account_id,
            account_username: $payment->account?->username,
            product_name: $productName,
            currency_amount: $credit?->amount,
            amount_paid: $payment->formattedTotalPaidAmount(),
            amount_refunded: $payment->refunded_amount > 0 ? $payment->formattedRefundedAmount() : null,
            payment_status: match (true) {
                $payment->reversal_reason !== null => $payment->reversal_reason->value,
                $payment->refunded_amount > 0 => 'partially_refunded',
                default => 'paid',
            },
            currency_status: match (true) {
                $payment->reversed_at !== null => 'reversed',
                $credit !== null => 'credited',
                default => 'pending',
            },
            created_at: $payment->created_at,
        );
    }
}
