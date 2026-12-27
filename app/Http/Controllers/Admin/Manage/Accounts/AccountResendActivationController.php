<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Core\Utilities\Redact;
use App\Domains\Activation\Exceptions\AccountAlreadyActivatedException;
use App\Domains\Activation\UseCases\SendActivationEmail;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;

class AccountResendActivationController
{
    use AuthorizesPermissions;

    public function __invoke(Account $account, SendActivationEmail $sendActivationEmail): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        try {
            $sendActivationEmail->execute($account);
        } catch (AccountAlreadyActivatedException) {
            // Only reachable from a stale page: the reloaded account page shows it is activated.
            return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account);
        }

        $email = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)
            ? $account->email
            : Redact::email($account->email);

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Activation email sent to '.$email]);
    }
}
