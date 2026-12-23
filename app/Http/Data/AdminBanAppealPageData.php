<?php

namespace App\Http\Data;

use Spatie\LaravelData\Data;

final class AdminBanAppealPageData extends Data
{
    public function __construct(
        public AdminBanAppealData $banAppeal,
    ) {}
}
