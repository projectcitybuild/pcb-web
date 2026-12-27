<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Review\BanAppeals\AdminBanAppealData;
use App\Models\Account;
use App\Models\BanAppeal;
use Illuminate\Pagination\LengthAwarePaginator;

class AccountBanAppealController extends WebController
{
    use AuthorizesPermissions;

    public function index(Account $account): LengthAwarePaginator
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW);

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        return $account->banAppeals()
            ->paginate(100)
            ->through(fn (BanAppeal $appeal): array => AdminBanAppealData::fromModel($appeal, $canViewEmail)->toArray());
    }
}
