<?php

namespace App\Http\Data\Admin\Manage\Homes;

use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use App\Http\Data\Api\v3\Players\Homes\MinecraftHomeData;
use Spatie\LaravelData\Data;

final class AdminHomeEditPageData extends Data
{
    public function __construct(
        public MinecraftHomeData $home,
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
