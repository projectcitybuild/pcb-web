<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminProductEditPageData extends Data
{
    public function __construct(
        public AdminProductData $product,
    ) {}
}
