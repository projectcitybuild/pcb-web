<?php

namespace App\Http\Data\Admin\Manage\Homes;

use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use Spatie\LaravelData\Data;

final class AdminHomeCreatePageData extends Data
{
    public function __construct(
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
