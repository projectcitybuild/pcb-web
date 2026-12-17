<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Core\Domains\Discord\DiscordRoleSyncDispatcher;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminAccountRoleData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Response;

class AccountRoleController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function index(Request $request, Account $account): Response
    {
        $this->requires(WebManagePermission::ROLES_ASSIGN);

        $roles = Role::where('is_default', false)
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->where('is_admin', false))
            ->get();
        $accountRoleIds = $account->roles->pluck(Role::primaryKey());

        return $this->inertiaRender('Accounts/AccountRoleSelect', [
            'roles' => $roles->map(AdminAccountRoleData::fromModel(...))->all(),
            'account_role_ids' => $accountRoleIds ?? [],
            'account_id' => $account->id,
        ]);
    }

    public function update(
        Request $request,
        Account $account,
        DiscordRoleSyncDispatcher $dispatcher,
    ): RedirectResponse {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requires(WebManagePermission::ROLES_ASSIGN);

        $validated = collect($request->validate([
            'account_role_ids' => ['array'],
            'account_role_ids.*' => ['integer', 'exists:roles,id'],
        ]));
        $requestedRoleIds = collect($validated->get('account_role_ids', []))
            ->map(intval(...))
            ->unique()
            ->values();

        if (! $request->user()->isAdmin()) {
            $this->abortIfAdminRolesWouldChange($account, $requestedRoleIds);
        }

        $account->auditSync(
            'roles',
            $requestedRoleIds->all(),
            true,
            ['roles.id', 'roles.name'],
        );
        $dispatcher->dispatchForAccount($account);

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Roles updated successfully.']);
    }

    /**
     * Only administrators may grant or revoke admin roles, so a non-admin
     * cannot escalate their own account or demote an existing administrator.
     *
     * @param  Collection<int, int>  $requestedRoleIds
     */
    private function abortIfAdminRolesWouldChange(Account $account, Collection $requestedRoleIds): void
    {
        $currentAdminRoleIds = $account->roles()
            ->where('roles.is_admin', true)
            ->pluck('roles.id')
            ->map(intval(...))
            ->sort()
            ->values()
            ->all();

        $requestedAdminRoleIds = Role::whereIn(Role::primaryKey(), $requestedRoleIds)
            ->where('is_admin', true)
            ->pluck(Role::primaryKey())
            ->map(intval(...))
            ->sort()
            ->values()
            ->all();

        abort_unless($currentAdminRoleIds === $requestedAdminRoleIds, 403);
    }
}
