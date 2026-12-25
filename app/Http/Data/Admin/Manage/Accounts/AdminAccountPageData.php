<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;

final class AdminAccountPageData extends Data
{
    public function __construct(
        public AdminAccountData $account,
        public ?AdminAccountDeletionData $deletion = null,
    ) {}
}
