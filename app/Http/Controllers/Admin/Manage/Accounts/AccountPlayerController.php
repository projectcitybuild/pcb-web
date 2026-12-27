<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountPlayerSelectPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class AccountPlayerController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function __construct(
        private readonly ChangePlayerAccount $changePlayerAccount,
    ) {}

    public function create(Request $request, Account $account): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);

        return $this->inertiaRender('Accounts/AccountPlayerSelect', new AdminAccountPlayerSelectPageData(
            account_id: $account->id,
        ));
    }

    public function store(Request $request, Account $account): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        $validated = $request->validate([
            'uuid' => ['required', new MinecraftUUIDRule],
            'alias' => ['required', 'string'],
        ]);

        $uuid = MinecraftUUID::tryParse($validated['uuid']);
        $player = MinecraftPlayer::firstOrCreate($uuid, alias: $validated['alias']);

        $this->requiresAdminForStaff($player->account);

        $this->changePlayerAccount->execute($player, $account->id);

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Player linked successfully.']);
    }

    public function destroy(Request $request, Account $account, MinecraftPlayer $player): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);
        $this->requiresAdminForStaff($account);

        if ($player->account_id !== $account->id) {
            abort(404);
        }

        $this->changePlayerAccount->execute($player, accountId: null);

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Player unlinked successfully.']);
    }
}
