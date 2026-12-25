<?php

namespace App\Http\Data\Admin\Manage\Minecraft;

use Spatie\LaravelData\Data;

final class AdminMinecraftConfigPageData extends Data
{
    public function __construct(
        public MinecraftConfigPageData $config,
    ) {}
}
