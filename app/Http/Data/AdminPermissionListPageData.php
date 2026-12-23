<?php

namespace App\Http\Data;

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
