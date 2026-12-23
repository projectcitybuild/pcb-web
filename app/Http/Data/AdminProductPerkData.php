<?php

namespace App\Http\Data;

use App\Models\ProductPerk;
use Spatie\LaravelData\Data;

class AdminProductPerkData extends Data
{
    public function __construct(
        public int $perk_id,
        public string $name,
        public ?int $duration_months,
        public string $duration_label,
    ) {}

    public static function fromModel(ProductPerk $productPerk): self
    {
        return new self(
            perk_id: $productPerk->perk_id,
            name: $productPerk->perk->name,
            duration_months: $productPerk->duration_months,
            duration_label: $productPerk->durationLabel(),
        );
    }
}
