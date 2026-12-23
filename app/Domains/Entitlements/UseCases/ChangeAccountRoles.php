<?php

namespace App\Domains\Entitlements\UseCases;

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Models\Account;
use App\Models\Role;

/**
 * The only way to change the roles of an account, so that every change is audited and reaches Discord and the
 * Minecraft servers.
 */
final class ChangeAccountRoles
{
    private const array AUDITED_COLUMNS = ['roles.id', 'roles.name'];

    public function add(Account $account, Role $role): void
    {
        $account->auditSyncWithoutDetaching('roles', [$role->id], self::AUDITED_COLUMNS);
        EntitlementsChanged::dispatch($account->id);
    }

    public function remove(Account $account, Role $role): void
    {
        $account->auditDetach('roles', $role->id, true, self::AUDITED_COLUMNS);
        EntitlementsChanged::dispatch($account->id);
    }

    /**
     * @param  list<int>  $roleIds  Every role that the account has afterwards
     */
    public function replace(Account $account, array $roleIds): void
    {
        $account->auditSync('roles', $roleIds, true, self::AUDITED_COLUMNS);
        EntitlementsChanged::dispatch($account->id);
    }
}
