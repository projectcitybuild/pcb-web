<?php

namespace App\Domains\Shop\UseCases;

use App\Core\Data\Exceptions\InvalidInputException;
use App\Core\Domains\Payment\Data\PaymentType;
use App\Core\Domains\Payment\Data\ProductKind;
use App\Models\StripeProduct;
use Stripe\Exception\InvalidRequestException;
use Stripe\Price;
use Stripe\StripeClient;

final class SaveCurrencyPack
{
    public function __construct(
        private readonly StripeClient $stripeClient,
    ) {}

    /**
     * @param  array{name: string, description?: string|null, is_listed: bool}  $attributes
     *
     * @throws InvalidInputException If the Stripe price cannot be sold in the shop
     */
    public function create(string $priceId, int $currencyAmount, array $attributes): StripeProduct
    {
        $price = $this->retrievePrice($priceId);

        return StripeProduct::create([
            ...$attributes,
            'kind' => ProductKind::CURRENCY,
            'currency_amount' => $currencyAmount,
            'price_id' => $price->id,
            'product_id' => $price->product,
            'unit_amount' => $price->unit_amount,
            'currency' => $price->currency,
        ]);
    }

    /**
     * The price and the amount of currency cannot be changed, because a checkout that is still open must give what it
     * promised.
     *
     * @param  array{name: string, description?: string|null, is_listed: bool}  $attributes
     */
    public function update(StripeProduct $product, array $attributes): void
    {
        $product->update($attributes);
    }

    private function retrievePrice(string $priceId): Price
    {
        try {
            $price = $this->stripeClient->prices->retrieve($priceId);
        } catch (InvalidRequestException) {
            throw new InvalidInputException('price_id', 'Stripe has no price with this ID.');
        }

        $error = match (true) {
            PaymentType::fromString($price->type) !== PaymentType::ONE_TIME => 'The price must be a one-off price, not a subscription.',
            ! $price->active => 'The price is archived in Stripe.',
            ($price->unit_amount ?? 0) <= 0 => 'The price must have a fixed amount above zero.',
            default => null,
        };
        if ($error !== null) {
            throw new InvalidInputException('price_id', $error);
        }

        return $price;
    }
}
