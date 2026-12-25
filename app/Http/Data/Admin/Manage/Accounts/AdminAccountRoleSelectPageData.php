<?php

namespace App\Http\Data\Admin\Manage\Accounts;

use Spatie\LaravelData\Data;

final class AdminAccountRoleSelectPageData extends Data
{
    /**
     * @param  list<AdminAccountRoleData>  $roles
     * @param  list<int>  $account_role_ids
     */
    public function __construct(
        public array $roles,
        public array $account_role_ids,
        public int $account_id,
    ) {}
}
