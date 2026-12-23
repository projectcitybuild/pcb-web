<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminPlayerBanEditPageData extends Data
{
    public function __construct(
        public AdminGamePlayerBanData $ban,
    ) {}
}
