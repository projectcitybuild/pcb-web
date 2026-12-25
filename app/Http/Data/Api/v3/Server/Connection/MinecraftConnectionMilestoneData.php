<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\Milestone;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionMilestoneData')]
class MinecraftConnectionMilestoneData extends Data
{
    public function __construct(
        public string $display_name,
        public string $unicode_icon,
    ) {}

    public static function fromModel(Milestone $milestone): self
    {
        return new self(
            display_name: $milestone->display_name,
            unicode_icon: $milestone->unicode_icon,
        );
    }
}
