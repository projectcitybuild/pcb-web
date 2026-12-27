<?php

namespace App\Http\Controllers\Front;

use App\Domains\Donations\UseCases\BeginDonationCheckout;
use App\Domains\Donations\UseCases\GetRecentDonations;
use App\Http\Controllers\WebController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Cashier\Checkout;

final class DonationController extends WebController
{
    public function index(GetRecentDonations $getRecentDonations): View
    {
        return view('front.pages.donate.donate', [
            'target_funding' => config('donations.target_funding'),
            'recent_donations' => $getRecentDonations->get(),
        ]);
    }

    public function success(): View
    {
        return view('front.pages.donate.donate-thanks');
    }

    public function checkout(
        Request $request,
        BeginDonationCheckout $beginCheckoutUseCase,
    ): Checkout|RedirectResponse {
        $account = $request->user();
        if ($account === null) {
            return redirect()->back()->withErrors(['You must be logged-in to make a purchase']);
        }

        $validated = $request->validate([
            'price_id' => ['required', 'string'],
            'quantity' => ['int', 'between:1,999'],
            'is_public' => ['boolean'],
        ]);

        return $beginCheckoutUseCase->execute(
            account: $account,
            priceId: $validated['price_id'],
            numberOfMonthsToBuy: $validated['quantity'] ?? 1,
            isPublic: $request->boolean('is_public'),
        );
    }
}
