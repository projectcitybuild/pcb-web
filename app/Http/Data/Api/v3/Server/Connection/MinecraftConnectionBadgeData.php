<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\Badge;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionBadgeData')]
class MinecraftConnectionBadgeData extends Data
{
    public function __construct(
        public string $display_name,
        public string $unicode_icon,
    ) {}

    public static function fromModel(Badge $badge): self
    {
        return new self(
            display_name: $badge->display_name,
            unicode_icon: $badge->unicode_icon,
        );
    }
}
