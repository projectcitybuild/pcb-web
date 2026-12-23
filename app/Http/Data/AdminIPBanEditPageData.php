<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminIPBanEditPageData extends Data
{
    public function __construct(
        public AdminGameIPBanData $ban,
    ) {}
}
