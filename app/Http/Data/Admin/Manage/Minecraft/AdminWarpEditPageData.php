<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use Spatie\LaravelData\Data;

final class AdminWarpEditPageData extends Data
{
    public function __construct(
        public AdminWarpData $warp,
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
