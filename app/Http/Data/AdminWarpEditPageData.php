<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminWarpEditPageData extends Data
{
    public function __construct(
        public MinecraftWarpData $warp,
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
