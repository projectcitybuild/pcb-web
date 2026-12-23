<?php

namespace App\Http\Data;

use App\Models\Payment;
use App\Models\PerkGrant;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class AdminPurchaseData extends Data
{
    /**
     * @param  string  $payment_status  paid, partially_refunded, refunded or disputed
     * @param  string  $perk_status  pending, granted or revoked
     */
    public function __construct(
        public int $id,
        public ?int $account_id,
        public ?string $account_username,
        public string $product_name,
        public string $amount_paid,
        public ?string $amount_refunded,
        public string $payment_status,
        public string $perk_status,
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d\\TH:i:s.u\\Z', setTimeZone: 'UTC')]
        public ?CarbonInterface $created_at,
    ) {}

    public static function fromModel(Payment $payment, string $productName): self
    {
        return new self(
            id: $payment->id,
            account_id: $payment->account_id,
            account_username: $payment->account?->username,
            product_name: $productName,
            amount_paid: $payment->formattedTotalPaidAmount(),
            amount_refunded: $payment->refunded_amount > 0 ? $payment->formattedRefundedAmount() : null,
            payment_status: match (true) {
                $payment->reversal_reason !== null => $payment->reversal_reason->value,
                $payment->refunded_amount > 0 => 'partially_refunded',
                default => 'paid',
            },
            perk_status: match (true) {
                $payment->perkGrants->contains(fn (PerkGrant $grant): bool => $grant->revoked_at === null) => 'granted',
                $payment->perkGrants->isNotEmpty() || $payment->reversed_at !== null => 'revoked',
                default => 'pending',
            },
            created_at: $payment->created_at,
        );
    }
}
