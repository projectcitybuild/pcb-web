<?php

namespace App\Http\Data\Admin\Manage\Shop;

use Spatie\LaravelData\Data;

final class AdminProductEditPageData extends Data
{
    public function __construct(
        public AdminProductData $product,
    ) {}
}
