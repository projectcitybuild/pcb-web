<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Models\ShopItemPerk;
use Spatie\LaravelData\Data;

class AdminShopItemPerkData extends Data
{
    public function __construct(
        public int $perk_id,
        public string $name,
        public ?int $duration_months,
        public string $duration_label,
    ) {}

    public static function fromModel(ShopItemPerk $itemPerk): self
    {
        return new self(
            perk_id: $itemPerk->perk_id,
            name: $itemPerk->perk->name,
            duration_months: $itemPerk->duration_months,
            duration_label: $itemPerk->durationLabel(),
        );
    }
}
