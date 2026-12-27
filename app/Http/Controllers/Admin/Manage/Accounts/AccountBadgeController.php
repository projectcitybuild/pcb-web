<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountBadgeData;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountBadgeSelectPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Badge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class AccountBadgeController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function index(Request $request, Account $account): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW);

        $badges = Badge::get();
        $accountBadgeIds = $account->badges->pluck(Badge::primaryKey())->all();

        return $this->inertiaRender('Accounts/AccountBadgeSelect', new AdminAccountBadgeSelectPageData(
            badges: $badges->map(AdminAccountBadgeData::fromModel(...))->all(),
            account_badge_ids: $accountBadgeIds,
            account_id: $account->id,
        ));
    }

    public function update(Request $request, Account $account): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);

        $validated = $request->validate([
            'account_badge_ids' => ['array'],
            'account_badge_ids.*' => ['integer', 'distinct', Rule::exists(Badge::tableName(), 'id')],
        ]);

        $account->badges()->sync($validated['account_badge_ids'] ?? []);
        $account->minecraftAccount()->each(function ($player) {
            MinecraftPlayerUpdated::dispatch($player);
        });

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Badges updated successfully.']);
    }
}
