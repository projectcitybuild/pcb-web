<?php

namespace App\Domains\Permissions;

use App\Models\Account;
use App\Models\RoleWebPermission;
use Illuminate\Support\Str;

class PermissionsRepository
{
    /** @var array<int, array<int, string>> */
    private array $permissionNamesByAccountId = [];

    public function getPermissionNames(Account $account): array
    {
        return $this->permissionNamesByAccountId[$account->id] ??= RoleWebPermission::query()
            ->whereIn('role_id', $account->roles()->select('roles.id'))
            ->distinct()
            ->pluck('permission')
            ->all();
    }

    public function hasPermission(string $permissionName, Account $account): bool
    {
        if ($account->isAdmin()) {
            return true;
        }
        $permissions = $this->getPermissionNames($account);

        foreach ($permissions as $permission) {
            // Laravel's Str::is supports * wildcards
            if ($permission === $permissionName || Str::is($permissionName, $permission, ignoreCase: true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether whoever controls the account gets staff powers, on the website or in game.
     */
    public function belongsToStaff(Account $account): bool
    {
        return $account->isAdmin()
            || $account->isStaff()
            || $this->getPermissionNames($account) !== [];
    }
}
