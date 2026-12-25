<?php

namespace App\Http\Data\Admin\Manage\Roles;

use App\Http\Data\Admin\Manage\Permissions\AdminPermissionData;
use Spatie\LaravelData\Data;

final class AdminRolePermissionSelectPageData extends Data
{
    /**
     * @param  list<AdminPermissionData>  $available_permissions
     * @param  list<string>  $role_permissions
     */
    public function __construct(
        public array $available_permissions,
        public array $role_permissions,
        public int $role_id,
    ) {}
}
