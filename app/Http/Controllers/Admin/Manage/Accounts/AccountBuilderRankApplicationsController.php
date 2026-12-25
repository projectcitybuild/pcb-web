<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Review\BuilderRanks\AdminBuilderRankApplicationData;
use App\Models\Account;
use App\Models\BuilderRankApplication;

class AccountBuilderRankApplicationsController extends WebController
{
    use AuthorizesPermissions;

    public function index(Account $account)
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW);

        return $account
            ->builderRankApplications()
            ->paginate(50)
            ->through(fn (BuilderRankApplication $application): array => AdminBuilderRankApplicationData::fromModel($application)->toArray());
    }
}
