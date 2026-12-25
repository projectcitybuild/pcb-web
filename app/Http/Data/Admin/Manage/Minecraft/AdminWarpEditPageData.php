<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use App\Http\Data\Api\v3\Warps\MinecraftWarpData;
use Spatie\LaravelData\Data;

final class AdminWarpEditPageData extends Data
{
    public function __construct(
        public MinecraftWarpData $warp,
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
