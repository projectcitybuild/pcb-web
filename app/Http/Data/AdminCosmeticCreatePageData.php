<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminCosmeticCreatePageData extends Data
{
    /**
     * @param  list<AdminCosmeticSlotData>  $slots
     */
    public function __construct(
        public array $slots,
    ) {}
}
