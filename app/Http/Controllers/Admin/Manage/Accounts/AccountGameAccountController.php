<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Http\RedirectResponse;

class AccountGameAccountController
{
    use AuthorizesPermissions;

    public function delete(Account $account, MinecraftPlayer $minecraftPlayer, ChangePlayerAccount $changePlayerAccount): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        if ($minecraftPlayer->account_id !== $account->id) {
            abort(422);
        }

        $changePlayerAccount->execute($minecraftPlayer, accountId: null);

        return redirect()->back();
    }
}
