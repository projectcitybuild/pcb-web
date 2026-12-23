<?php

namespace App\Http\Data;

use App\Models\ProductPerk;
use App\Models\StripeProduct;
use Spatie\LaravelData\Data;

class AdminProductData extends Data
{
    /**
     * @param  list<AdminProductPerkData>  $perks
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public string $price_id,
        public ?string $price,
        public bool $is_listed,
        public array $perks,
    ) {}

    public static function fromModel(StripeProduct $product): self
    {
        return new self(
            id: $product->id,
            name: $product->name,
            description: $product->description,
            price_id: $product->price_id,
            price: $product->formattedPrice(),
            is_listed: $product->is_listed,
            perks: $product->perks
                ->map(fn (ProductPerk $productPerk): AdminProductPerkData => AdminProductPerkData::fromModel($productPerk))
                ->all(),
        );
    }
}
