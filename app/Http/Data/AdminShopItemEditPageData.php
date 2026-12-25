<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminShopItemEditPageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $perks
     */
    public function __construct(
        public AdminShopItemData $item,
        public array $perks,
    ) {}
}
