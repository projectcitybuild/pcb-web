<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminShopItemCreatePageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $perks
     */
    public function __construct(
        public array $perks,
    ) {}
}
