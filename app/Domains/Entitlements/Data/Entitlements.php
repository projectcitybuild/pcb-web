<?php

namespace App\Domains\Entitlements\Data;

use App\Domains\Permissions\PermissionsRepository;
use App\Models\Role;

/**
 * Everything an account is allowed to have in-game at the moment it was calculated.
 *
 * Web permissions are deliberately absent. They only come from roles that staff assigned, so that nothing a
 * player can buy ever grants access to the admin panel.
 *
 * @see PermissionsRepository
 */
final readonly class Entitlements
{
    /**
     * @param  list<Role>  $roles
     * @param  list<PermissionGroup>  $permissionGroups
     * @param  list<PermissionNode>  $permissionNodes
     * @param  list<OwnedCosmetic>  $cosmetics
     */
    public function __construct(
        public array $roles,
        public array $permissionGroups,
        public array $permissionNodes,
        public array $cosmetics,
        public HomeAllowance $homes,
    ) {}
}
