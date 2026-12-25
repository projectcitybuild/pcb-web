<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminHomeCreatePageData extends Data
{
    public function __construct(
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
