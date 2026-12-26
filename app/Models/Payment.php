<?php

namespace App\Models;

use App\Core\Domains\Payment\Data\PaymentReversalReason;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Core\Utilities\MoneyFormatter;
use App\Core\Utilities\Traits\HasStaticTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class Payment extends Model
{
    use HasFactory;
    use HasStaticTable;

    protected $table = 'payments';
    protected $fillable = [
        'account_id',
        'stripe_reference',
        'stripe_price',
        'stripe_product',
        'paid_currency',
        'paid_unit_amount',
        'original_currency',
        'original_unit_amount',
        'unit_quantity',
        'metadata',
        'stripe_payment_intent',
        'refunded_amount',
        'reversed_at',
        'reversal_reason',
        'created_at',
        'updated_at',
    ];
    protected $casts = [
        'metadata' => 'array',
        'refunded_amount' => 'integer',
        'reversed_at' => 'datetime',
        'reversal_reason' => PaymentReversalReason::class,
    ];

    /** @return BelongsTo<Account, $this> */
    public function account(): BelongsTo
    {
        return $this->belongsTo(
            related: Account::class,
            foreignKey: 'account_id',
        );
    }

    /** @return MorphMany<CurrencyTransaction, $this> */
    public function currencyTransactions(): MorphMany
    {
        return $this->morphMany(CurrencyTransaction::class, 'reference');
    }

    public function scopeWhereForCurrency(Builder $query): void
    {
        $query->whereExists(fn (QueryBuilder $query) => $query
            ->from('stripe_products')
            ->whereColumn('stripe_products.product_id', 'payments.stripe_product')
            ->whereColumn('stripe_products.price_id', 'payments.stripe_price')
            ->where('stripe_products.kind', ProductKind::CURRENCY->value));
    }

    /**
     * The product that was paid for, which is null if it is not one we know.
     */
    public function stripeProduct(): ?StripeProduct
    {
        return StripeProduct::where('product_id', $this->stripe_product)
            ->where('price_id', $this->stripe_price)
            ->first();
    }

    public function isForCurrency(): bool
    {
        return $this->stripeProduct()?->kind === ProductKind::CURRENCY;
    }

    /**
     * The original amount without what was refunded. Refunds are in the currency that the customer paid, which can
     * differ from the currency of the original amount, so the same share is taken off.
     */
    public function amountKept(): int
    {
        if ($this->reversed_at !== null) {
            return 0;
        }

        $paidAmount = $this->paid_unit_amount * $this->unit_quantity;
        $refundedShare = $paidAmount <= 0 ? 0 : min(1, $this->refunded_amount / $paidAmount);

        return (int) round($this->originalAmount() * (1 - $refundedShare));
    }

    public function originalAmount(): int
    {
        return $this->original_unit_amount * $this->unit_quantity;
    }

    public function formattedTotalPaidAmount(): string
    {
        return $this->formatAmount($this->paid_unit_amount * $this->unit_quantity);
    }

    public function formattedRefundedAmount(): string
    {
        return $this->formatAmount($this->refunded_amount);
    }

    private function formatAmount(int $amount): string
    {
        return MoneyFormatter::format($amount, $this->paid_currency);
    }
}
