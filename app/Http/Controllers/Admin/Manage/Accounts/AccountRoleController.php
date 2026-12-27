<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\Entitlements\UseCases\ChangeAccountRoles;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountRoleData;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountRoleSelectPageData;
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
            ->when(! $request->user()->isAdmin(), fn ($query) => $query->whereNotForStaff())
            ->get();
        $accountRoleIds = $account->roles->pluck(Role::primaryKey())->all();

        return $this->inertiaRender('Accounts/AccountRoleSelect', new AdminAccountRoleSelectPageData(
            roles: $roles->map(AdminAccountRoleData::fromModel(...))->all(),
            account_role_ids: $accountRoleIds,
            account_id: $account->id,
        ));
    }

    public function update(Request $request, Account $account, ChangeAccountRoles $changeAccountRoles): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requires(WebManagePermission::ROLES_ASSIGN);
        // Otherwise removing a staff role would also remove the protection of the account
        $this->requiresAdminForStaff($account);

        $validated = collect($request->validate([
            'account_role_ids' => ['array'],
            'account_role_ids.*' => ['integer', 'exists:roles,id'],
        ]));
        $requestedRoleIds = collect($validated->get('account_role_ids', []))
            ->map(intval(...))
            ->unique()
            ->values();

        if (! $request->user()->isAdmin()) {
            $this->abortIfStaffRoleRequested($requestedRoleIds);
        }

        $changeAccountRoles->replace($account, $requestedRoleIds->all());

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Roles updated successfully.']);
    }

    /**
     * Only administrators may grant roles with staff powers. Otherwise staff could give themselves more permissions
     * through another account.
     *
     * @param  Collection<int, int>  $requestedRoleIds
     */
    private function abortIfStaffRoleRequested(Collection $requestedRoleIds): void
    {
        $grantableRoleCount = Role::whereIn(Role::primaryKey(), $requestedRoleIds)
            ->whereNotForStaff()
            ->count();

        abort_if($grantableRoleCount !== $requestedRoleIds->count(), 403);
    }
}
