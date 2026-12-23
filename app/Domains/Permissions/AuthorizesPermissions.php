<?php

namespace App\Domains\Permissions;

use Illuminate\Support\Facades\Gate;

trait AuthorizesPermissions
{
    private const GATE_NAME = 'permission';

    public function requires(string|WebAnalyzePermission|WebManagePermission|WebReviewPermission $permission)
    {
        if (! $this->can($permission)) {
            abort(403);
        }
    }

    public function can(string|WebAnalyzePermission|WebManagePermission|WebReviewPermission $permission)
    {
        $node = is_string($permission) ? $permission : $permission->value;

        return Gate::allows(self::GATE_NAME, $node);
    }
}
