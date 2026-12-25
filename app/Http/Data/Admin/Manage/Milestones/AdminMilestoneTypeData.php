<?php

namespace App\Http\Data\Admin\Manage\Milestones;

use App\Domains\Milestones\Data\MilestoneType;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

class AdminMilestoneTypeData extends Data
{
    /**
     * @param  string  $unit  Unit of the threshold, in the plural
     */
    public function __construct(
        public MilestoneType $value,
        public string $label,
        public string $unit,
        public int $max_threshold,
    ) {}

    public static function fromType(MilestoneType $type): self
    {
        return new self(
            value: $type,
            label: $type->label(),
            unit: Str::plural($type->unit()),
            max_threshold: $type->maxThreshold(),
        );
    }

    /**
     * @return list<self>
     */
    public static function options(): array
    {
        return array_map(self::fromType(...), MilestoneType::cases());
    }
}
