<?php

namespace App\Http\Data\Admin\Manage\Badges;

use App\Http\Data\Admin\Manage\Accounts\AdminAccountBadgeData;
use Spatie\LaravelData\Data;

final class AdminBadgeEditPageData extends Data
{
    public function __construct(
        public AdminAccountBadgeData $badge,
    ) {}
}
