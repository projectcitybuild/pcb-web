<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class MinecraftWarpNameData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}
}
