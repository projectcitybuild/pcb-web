<?php

namespace App\Http\Controllers\Front\Account;

use App\Http\Controllers\WebController;
use App\Models\DonationPerk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AccountProfileController extends WebController
{
    public function show(Request $request): View
    {
        $account = $request->user()->load([
            'minecraftAccount',
            'discordAccount',
            'donationPerks.donationTier',
        ]);

        $activeDonationPerk = $account->donationPerks
            ->filter(fn (DonationPerk $perk) => $perk->isActive())
            ->sortByDesc('expires_at')
            ->first();

        return view('front.pages.account.profile')
            ->with(compact('account', 'activeDonationPerk'));
    }
}
