<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Models\StripeProduct;
use Spatie\LaravelData\Data;

/**
 * A pack of in-game currency.
 */
class AdminProductData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $currency_amount,
        public string $price_id,
        public ?string $price,
        public bool $is_listed,
    ) {}

    public static function fromModel(StripeProduct $product): self
    {
        return new self(
            id: $product->id,
            name: $product->name,
            description: $product->description,
            currency_amount: $product->currency_amount,
            price_id: $product->price_id,
            price: $product->formattedPrice(),
            is_listed: $product->is_listed,
        );
    }
}
