<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminWorldEditPageData extends Data
{
    public function __construct(
        public MinecraftWorldData $world,
    ) {}
}
