<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\EmailChange\UseCases\UpdateAccountEmail;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Models\Account;
use App\Models\EmailChange;
use Illuminate\Http\RedirectResponse;

class AccountApproveEmailChangeController extends WebController
{
    use AuthorizesPermissions;

    public function __invoke(
        Account $account,
        EmailChange $accountEmailChange,
        UpdateAccountEmail $updateAccountEmail,
    ): RedirectResponse {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        if (! $accountEmailChange->account->is($account)) {
            abort(422);
        }

        $updateAccountEmail->execute(
            account: $account,
            emailChangeRequest: $accountEmailChange,
            oldEmail: $account->email,
        );

        return redirect()->back()
            ->with(['success' => 'Email change force approved']);
    }
}
