<?php

namespace App\Http\Controllers\Admin\Manage\Roles;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Roles\AdminRoleData;
use App\Http\Data\Admin\Manage\Roles\AdminRoleEditPageData;
use App\Http\Requests\Admin\Manage\RoleRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request): Response
    {
        $this->requires(WebManagePermission::ROLES_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'minecraft_name' => 'minecraft_name',
            'role_type' => 'role_type',
            'display_priority' => 'display_priority',
            'is_default' => 'is_default',
            'is_admin' => 'is_admin',
            'additional_homes' => 'additional_homes',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $roles = function () use ($sortableColumns, $sortState) {
            $query = Role::with('permissions')
                ->withCount('accounts')
                ->withCount('permissions');

            if ($sortState['sort'] === null) {
                $query->orderBy('role_type', 'desc')
                    ->orderBy('display_priority', 'asc')
                    ->orderBy('id', 'desc');
            } else {
                $this->applyAdminListSort($query, $sortableColumns, $sortState, 'role_type');
            }

            $roles = $query->get();

            // Default role doesn't have assigned members
            $roles
                ->where('is_default', true)
                ->each(fn (Role $role) => $role->setAttribute('accounts_count', Account::whereHasDefaultRole()->count()));

            return $roles;
        };

        return $this->inertiaRender('Roles/RoleList', [
            'roles' => Inertia::defer(fn () => $roles()->map(
                fn (Role $role): array => AdminRoleData::fromModel($role)->toArray(),
            )),
            ...$sortState,
        ]);
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::ROLES_EDIT);

        return $this->inertiaRender('Roles/RoleCreate');
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($validated['additional_homes'] === 0) {
            $validated['additional_homes'] = null;
        }

        Role::create($validated);

        return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
            ->with(['success' => 'Role created successfully.']);
    }

    public function edit(Role $role): Response
    {
        $this->requires(WebManagePermission::ROLES_EDIT);

        return $this->inertiaRender('Roles/RoleEdit', new AdminRoleEditPageData(
            role: AdminRoleData::fromModel($role->loadCount('permissions')),
        ));
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->is_admin && ! $request->user()->isAdmin(), 403);

        $validated = $request->validated();

        if ($validated['additional_homes'] === 0) {
            $validated['additional_homes'] = null;
        }

        $role->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
            ->with(['success' => 'Role updated successfully.']);
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->requires(WebManagePermission::ROLES_EDIT);

        // Deleting a role takes it from everybody who has it, and only administrators may take roles from staff
        abort_unless($request->user()->isAdmin() || Role::whereKey($role->id)->whereNotForStaff()->exists(), 403);

        if ($role->discordRoleMappings()->exists()) {
            return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
                ->withErrors([
                    'role' => 'This role has a Discord mapping. Disable the mapping instead of deleting it so the bot can remove the managed Discord role.',
                ]);
        }

        $role->delete();

        return to_route(RoutesWebAdmin::MANAGE_ROLES_INDEX)
            ->with(['success' => 'Role deleted successfully.']);
    }
}
