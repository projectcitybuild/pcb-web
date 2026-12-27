<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\Mfa\Notifications\MfaDisabledNotification;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;

class AccountMfaController extends WebController
{
    use AuthorizesPermissions;

    public function destroy(Account $account): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        $account->resetTotp();
        $account->save();
        $account->notify(new MfaDisabledNotification);

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Account 2FA deactivated']);
    }
}
