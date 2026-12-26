<?php

namespace App\Http\Data\Admin\Manage\Homes;

use App\Http\Data\Admin\Manage\Minecraft\MinecraftWorldData;
use Spatie\LaravelData\Data;

final class AdminHomeEditPageData extends Data
{
    public function __construct(
        public AdminHomeData $home,
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
