<?php

namespace App\Http\Data\Admin\Manage\Players;

use App\Http\Data\Api\v3\Players\MinecraftPlayerData;
use Spatie\LaravelData\Data;

final class AdminPlayerPageData extends Data
{
    public function __construct(
        public MinecraftPlayerData $player,
    ) {}
}
