<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminMinecraftConfigPageData extends Data
{
    public function __construct(
        public MinecraftConfigPageData $config,
    ) {}
}
