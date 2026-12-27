<?php

namespace App\Domains\Permissions;

use App\Models\Account;
use Illuminate\Support\Facades\Auth;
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

    /**
     * Only administrators may change who controls the account of a staff member, because that also hands over its powers.
     */
    public function requiresAdminForStaff(?Account $account): void
    {
        if ($account === null || Auth::user()?->isAdmin()) {
            return;
        }

        abort_if(app(PermissionsRepository::class)->belongsToStaff($account), 403);
    }
}
