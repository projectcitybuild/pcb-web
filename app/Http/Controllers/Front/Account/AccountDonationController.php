<?php

namespace App\Http\Controllers\Front\Account;

use App\Http\Controllers\WebController;
use App\Models\DonationPerk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class AccountDonationController extends WebController
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $user->load([
            'donations',
            'donations.payment',
            'donationPerks',
            'donationPerks.donation',
            'donationPerks.donationTier',
        ]);

        $donationPerks = $user->donationPerks->sortByDesc(fn (DonationPerk $perk) => [$perk->isActive(), $perk->donation?->created_at]);
        $donations = $user->donations->sortByDesc('created_at');

        return view('front.pages.account.account-donations')
            ->with(compact('donations', 'donationPerks'));
    }
}
