<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminHomeEditPageData extends Data
{
    public function __construct(
        public MinecraftHomeData $home,
    ) {}
}
