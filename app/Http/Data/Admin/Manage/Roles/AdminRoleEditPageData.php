<?php

namespace App\Http\Data\Admin\Manage\Roles;

use Spatie\LaravelData\Data;

final class AdminRoleEditPageData extends Data
{
    public function __construct(
        public AdminRoleData $role,
    ) {}
}
