<?php

namespace App\Http\Data\Admin\Manage\Players;

use Spatie\LaravelData\Data;

final class AdminPlayerPageData extends Data
{
    public function __construct(
        public AdminPlayerData $player,
    ) {}
}
