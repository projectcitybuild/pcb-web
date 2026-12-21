<?php

namespace App\Http\Controllers\Admin\Manage\Roles;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminPermissionData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RolePermissionController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function index(Request $request, Role $role)
    {
        $this->requires(WebManagePermission::PERMISSIONS_ASSIGN);

        $permissions = Permission::orderBy('name', 'asc')
            ->get()
            ->map(fn (Permission $permission): array => AdminPermissionData::fromModel($permission)->toArray());
        $rolePermissionIds = $role->permissions->pluck(Permission::primaryKey());

        return $this->inertiaRender('Roles/RolePermissionSelect', [
            'permissions' => $permissions,
            'role_permission_ids' => $rolePermissionIds ?? [],
            'role_id' => $role->id,
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $this->requires(WebManagePermission::PERMISSIONS_ASSIGN);

        // A non-admin may not change an admin role, or grant permissions to a role they hold themselves.
        $actor = $request->user();
        abort_if(
            ! $actor->isAdmin() && ($role->is_admin || $actor->roles->contains($role)),
            403,
        );

        $validated = collect($request->validate([
            'role_permission_ids' => ['array'],
            'role_permission_ids.*' => ['integer', 'distinct', Rule::exists(Permission::tableName(), 'id')],
        ]));

        $role->auditSync(
            'permissions',
            $validated->get('role_permission_ids', []),
            true,
            ['permissions.id', 'permissions.name'],
        );

        return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
            ->with(['success' => 'Role permissions updated successfully.']);
    }
}
