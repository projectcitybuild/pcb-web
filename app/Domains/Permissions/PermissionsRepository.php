<?php

namespace App\Domains\Permissions;

use App\Models\Account;
use Illuminate\Support\Str;

class PermissionsRepository
{
    /** @var array<int, array<int, string>> */
    private array $permissionNamesByAccountId = [];

    public function getPermissionNames(Account $account): array
    {
        return $this->permissionNamesByAccountId[$account->id] ??= $account->roles()
            ->with('permissions')
            ->get()
            ->pluck('permissions.*.name')
            ->flatten()
            ->unique()
            ->toArray();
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

}
