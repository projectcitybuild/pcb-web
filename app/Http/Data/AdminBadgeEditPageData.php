<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminBadgeEditPageData extends Data
{
    public function __construct(
        public AdminAccountBadgeData $badge,
    ) {}
}
