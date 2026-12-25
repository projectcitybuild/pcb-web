<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use Spatie\LaravelData\Data;

final class AdminWorldEditPageData extends Data
{
    public function __construct(
        public MinecraftWorldData $world,
    ) {}
}
