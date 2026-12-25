<?php

namespace App\Http\Data\Admin\Manage\Permissions;

use Spatie\LaravelData\Data;

final class AdminPermissionListPageData extends Data
{
    /**
     * @param  list<AdminPermissionData>  $available_permissions
     */
    public function __construct(
        public array $available_permissions,
    ) {}
}
