<?php

namespace App\Http\Controllers\Admin\Manage\Roles;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\UseCases\UpdateRolePermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebPermissions;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Permissions\AdminPermissionData;
use App\Http\Data\Admin\Manage\Roles\AdminRolePermissionSelectPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class RolePermissionController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function index(Request $request, Role $role): Response
    {
        $this->requires(WebManagePermission::PERMISSIONS_ASSIGN);

        $names = WebPermissions::names();

        return $this->inertiaRender('Roles/RolePermissionSelect', new AdminRolePermissionSelectPageData(
            available_permissions: array_map(
                fn (string $name): AdminPermissionData => new AdminPermissionData($name),
                $names,
            ),
            // Leaves out names that no longer exist, which are removed when the form is saved
            role_permissions: $role->permissions()->whereIn('permission', $names)->pluck('permission')->all(),
            role_id: $role->id,
        ));
    }

    public function update(Request $request, Role $role, UpdateRolePermissions $updateRolePermissions): RedirectResponse
    {
        $this->requires(WebManagePermission::PERMISSIONS_ASSIGN);

        // A non-admin may not change an admin role, or grant permissions to a role they hold themselves.
        $actor = $request->user();
        abort_if(
            ! $actor->isAdmin() && ($role->is_admin || $actor->roles->contains($role)),
            403,
        );

        $validated = $request->validate([
            'role_permissions' => ['array'],
            'role_permissions.*' => ['string', 'distinct', Rule::in(WebPermissions::names())],
        ]);

        $updateRolePermissions->execute($role, $validated['role_permissions'] ?? []);

        return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
            ->with(['success' => 'Role permissions updated successfully.']);
    }
}
