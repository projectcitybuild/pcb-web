<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Domains\AccountDeletion\Exceptions\DeletionBlockedException;
use App\Domains\AccountDeletion\Services\AccountBilling;
use App\Domains\AccountDeletion\UseCases\RequestAccountDeletion;
use App\Domains\Login\UseCases\LogoutAccount;
use App\Http\Controllers\WebController;
use App\Http\Requests\Front\Account\AccountDeleteRequest;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Stripe\Exception\ApiErrorException;

final class DeleteAccountController extends WebController
{
    private const string BILLING_UNAVAILABLE = 'We could not check your billing, so your account cannot be deleted right now. Please try again later.';

    public function show(Request $request, AccountBilling $billing): View
    {
        try {
            $blockers = $billing->blockers($request->user());
        } catch (ApiErrorException $exception) {
            report($exception);
            $blockers = [self::BILLING_UNAVAILABLE];
        }

        return view('front.pages.account.settings.delete-account', [
            'blockers' => $blockers,
            'graceDays' => RequestAccountDeletion::GRACE_DAYS,
        ]);
    }

    public function destroy(
        AccountDeleteRequest $request,
        RequestAccountDeletion $requestAccountDeletion,
        LogoutAccount $logoutAccount,
    ): RedirectResponse {
        try {
            $requestAccountDeletion->execute($request->user());
        } catch (DeletionBlockedException $exception) {
            return back()->withErrors(['error' => $exception->getMessage()]);
        } catch (ApiErrorException $exception) {
            report($exception);

            return back()->withErrors(['error' => self::BILLING_UNAVAILABLE]);
        }

        $logoutAccount->execute();

        return redirect()
            ->route(RoutesWebFront::FRONT_LOGIN)
            ->with('success', 'Your account has been deleted. We have emailed you the details.');
    }
}
