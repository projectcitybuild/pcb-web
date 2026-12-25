<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Domains\Cosmetics\Data\CosmeticSlot;
use Spatie\LaravelData\Data;

final class AdminCosmeticSlotData extends Data
{
    /**
     * @param  list<AdminCosmeticFieldData>  $fields
     */
    public function __construct(
        public CosmeticSlot $value,
        public string $label,
        public array $fields,
    ) {}

    public static function fromSlot(CosmeticSlot $slot): self
    {
        return new self($slot, $slot->label(), AdminCosmeticFieldData::fromFields($slot->fields()));
    }
}
