<?php

namespace App\Domains\Shop\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Core\Domains\Payment\Data\PaymentType;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Models\ProductPerk;
use App\Models\StripeProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Price;
use Stripe\StripeClient;

final class SaveProduct
{
    public function __construct(
        private readonly StripeClient $stripeClient,
        private readonly AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, is_listed: bool}  $attributes
     * @param  list<array{perk_id: int, duration_months: int|null}>  $perks
     *
     * @throws ValidationException If the Stripe price cannot be sold in the shop
     */
    public function create(string $priceId, array $attributes, array $perks): StripeProduct
    {
        $price = $this->retrievePrice($priceId);

        return DB::transaction(function () use ($price, $attributes, $perks): StripeProduct {
            $product = StripeProduct::create([
                ...$attributes,
                'kind' => ProductKind::SHOP,
                'price_id' => $price->id,
                'product_id' => $price->product,
                'unit_amount' => $price->unit_amount,
                'currency' => $price->currency,
            ]);
            $this->replacePerks($product, $perks);

            return $product;
        });
    }

    /**
     * The price cannot be changed, because a checkout that is still open would then have no matching product.
     *
     * @param  array{name: string, description?: string|null, is_listed: bool}  $attributes
     * @param  list<array{perk_id: int, duration_months: int|null}>  $perks
     */
    public function update(StripeProduct $product, array $attributes, array $perks): void
    {
        DB::transaction(function () use ($product, $attributes, $perks): void {
            $product->update($attributes);
            $this->replacePerks($product, $perks);
        });
    }

    private function retrievePrice(string $priceId): Price
    {
        try {
            $price = $this->stripeClient->prices->retrieve($priceId);
        } catch (InvalidRequestException) {
            throw ValidationException::withMessages(['price_id' => 'Stripe has no price with this ID.']);
        }

        $error = match (true) {
            PaymentType::fromString($price->type) !== PaymentType::ONE_TIME => 'The price must be a one-off price, not a subscription.',
            ! $price->active => 'The price is archived in Stripe.',
            ($price->unit_amount ?? 0) <= 0 => 'The price must have a fixed amount above zero.',
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['price_id' => $error]);
        }

        return $price;
    }

    /**
     * @param  list<array{perk_id: int, duration_months: int|null}>  $perks
     */
    private function replacePerks(StripeProduct $product, array $perks): void
    {
        $before = $this->describePerks($product);
        $product->perks()->delete();
        $product->perks()->createMany($perks);
        $after = $this->describePerks($product);

        if ($before !== $after) {
            $this->auditEventRecorder->record(
                subject: $product,
                event: 'sync',
                oldValues: ['perks' => $before],
                newValues: ['perks' => $after],
            );
        }
    }

    /**
     * @return list<string>
     */
    private function describePerks(StripeProduct $product): array
    {
        return $product->perks()
            ->with('perk')
            ->orderBy('perk_id')
            ->get()
            ->map(fn (ProductPerk $productPerk): string => "{$productPerk->perk->name} ({$productPerk->durationLabel()})")
            ->all();
    }
}
