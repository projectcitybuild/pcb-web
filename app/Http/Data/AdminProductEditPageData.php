<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminProductEditPageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $perks
     */
    public function __construct(
        public AdminProductData $product,
        public array $perks,
    ) {}
}
