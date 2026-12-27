<?php

namespace App\Http\Controllers\Front\Account;

use App\Domains\MinecraftPlayers\UseCases\ChangePlayerAccount;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use App\Models\MinecraftPlayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountGameAccountController extends WebController
{
    public function index(): RedirectResponse
    {
        return redirect()->route(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
    }

    public function destroy(MinecraftPlayer $minecraftPlayer, Request $request, ChangePlayerAccount $changePlayerAccount): RedirectResponse
    {
        if ($minecraftPlayer->account_id !== $request->user()->id) {
            abort(403, 'You cannot unlink an account that belongs to a different user');
        }

        $changePlayerAccount->execute($minecraftPlayer, accountId: null);

        return redirect()->back();
    }
}
