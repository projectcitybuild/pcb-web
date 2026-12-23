<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPlayerPageData extends Data
{
    public function __construct(
        public MinecraftPlayerData $player,
    ) {}
}
