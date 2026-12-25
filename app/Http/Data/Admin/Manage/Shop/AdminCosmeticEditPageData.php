<?php

namespace App\Http\Data\Admin\Manage\Shop;

use Spatie\LaravelData\Data;

final class AdminCosmeticEditPageData extends Data
{
    /**
     * @param  list<AdminCosmeticSlotData>  $slots  Only the slot of the cosmetic, because it can't change
     */
    public function __construct(
        public AdminCosmeticData $cosmetic,
        public array $slots,
    ) {}
}
