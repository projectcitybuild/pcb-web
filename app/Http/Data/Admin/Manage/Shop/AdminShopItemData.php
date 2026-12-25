<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Models\ShopItem;
use App\Models\ShopItemPerk;
use Spatie\LaravelData\Data;

class AdminShopItemData extends Data
{
    /**
     * @param  list<AdminShopItemPerkData>  $perks
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $price,
        public bool $is_listed,
        public array $perks,
    ) {}

    public static function fromModel(ShopItem $item): self
    {
        return new self(
            id: $item->id,
            name: $item->name,
            description: $item->description,
            price: $item->price,
            is_listed: $item->is_listed,
            perks: $item->perks
                ->map(fn (ShopItemPerk $itemPerk): AdminShopItemPerkData => AdminShopItemPerkData::fromModel($itemPerk))
                ->all(),
        );
    }
}
