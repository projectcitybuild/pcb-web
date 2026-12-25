<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use Spatie\LaravelData\Data;

final class AdminWarpCreatePageData extends Data
{
    public function __construct(
        /** @var list<MinecraftWorldData> */
        public array $worlds,
    ) {}
}
