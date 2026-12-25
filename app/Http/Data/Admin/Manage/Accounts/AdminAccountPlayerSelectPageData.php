<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;

final class AdminAccountPlayerSelectPageData extends Data
{
    public function __construct(
        public int $account_id,
    ) {}
}
