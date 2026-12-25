<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Models\Perk;
use Spatie\LaravelData\Data;

class AdminPerkData extends Data
{
    /**
     * @param  list<string>  $permission_nodes
     * @param  list<int>  $cosmetic_ids
     * @param  bool  $has_grants  Whether any account was ever given the perk
     * @param  bool  $is_deletable  Whether nothing refers to the perk
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $additional_homes,
        public string $stacking,
        public ?int $max_quantity,
        public array $permission_nodes,
        public array $cosmetic_ids,
        public bool $has_grants,
        public bool $is_deletable,
    ) {}

    public static function fromModel(Perk $perk): self
    {
        return new self(
            id: $perk->id,
            name: $perk->name,
            description: $perk->description,
            additional_homes: $perk->additional_homes,
            stacking: $perk->stacking->value,
            max_quantity: $perk->max_quantity,
            permission_nodes: $perk->permissions->pluck('node')->all(),
            cosmetic_ids: $perk->cosmetics->modelKeys(),
            has_grants: $perk->grants_exists,
            is_deletable: ! $perk->grants_exists && ! $perk->shop_items_exists,
        );
    }
}
