<?php

namespace App\Http\Data\Admin\Review\BanAppeals;

use Spatie\LaravelData\Data;

final class AdminBanAppealPageData extends Data
{
    public function __construct(
        public AdminBanAppealData $banAppeal,
    ) {}
}
