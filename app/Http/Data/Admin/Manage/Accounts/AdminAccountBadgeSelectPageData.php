<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;

final class AdminAccountBadgeSelectPageData extends Data
{
    /**
     * @param  list<AdminAccountBadgeData>  $badges
     * @param  list<int>  $account_badge_ids
     */
    public function __construct(
        public array $badges,
        public array $account_badge_ids,
        public int $account_id,
    ) {}
}
