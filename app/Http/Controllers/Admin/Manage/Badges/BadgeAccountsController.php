<?php

namespace App\Http\Controllers\Admin\Manage\Badges;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountBadgeData;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Models\Account;
use App\Models\Badge;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class BadgeAccountsController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request, Badge $badge): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::BADGES_VIEW);

        $sortableColumns = [
            'id' => 'accounts.id',
            'username' => 'username',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $accounts = function () use ($badge, $sortableColumns, $sortState) {
            $query = $badge->accounts();
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'accounts.id', 'asc');

            return $query->paginate(50);
        };
        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        return $this->adminList(
            $request,
            component: 'Badges/BadgeAccountList',
            prop: 'accounts',
            paginate: $accounts,
            toData: fn (Account $account): AdminAccountData => AdminAccountData::fromModel($account, $canViewEmail),
            props: [
                'badge' => AdminAccountBadgeData::fromModel($badge),
                ...$sortState,
            ],
        );
    }
}
