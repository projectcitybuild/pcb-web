<?php

namespace App\Http\Controllers\Admin\Manage\Roles;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Http\Data\Admin\Manage\Roles\AdminRoleData;
use App\Models\Account;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class RoleAccountController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request, Role $role): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::ROLES_VIEW);

        $sortableColumns = [
            'id' => 'accounts.id',
            'username' => 'username',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $accounts = function () use ($role, $sortableColumns, $sortState) {
            // Default role doesn't have assigned members
            $query = $role->is_default ? Account::whereHasDefaultRole() : $role->accounts();
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'accounts.id', 'asc');

            return $query->paginate(50);
        };
        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        return $this->adminList(
            $request,
            component: 'Roles/RoleAccountList',
            prop: 'accounts',
            paginate: $accounts,
            toData: fn (Account $account): AdminAccountData => AdminAccountData::fromModel($account, $canViewEmail),
            props: [
                'role' => AdminRoleData::fromModel($role),
                ...$sortState,
            ],
        );
    }
}
