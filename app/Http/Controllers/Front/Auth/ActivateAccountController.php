<?php

namespace App\Http\Controllers\Front\Auth;

use App\Domains\Activation\Exceptions\AccountAlreadyActivatedException;
use App\Domains\Activation\Exceptions\ActivationAccountMismatchException;
use App\Domains\Activation\UseCases\ActivateUnverifiedAccount;
use App\Domains\Activation\UseCases\SendActivationEmail;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ActivateAccountController extends WebController
{
    public function show(Request $request): View
    {
        return view('front.pages.auth.activate.verify-mail')
            ->with('email', $request->user()->email);
    }

    public function activate(
        Request $request,
        string $token,
        ActivateUnverifiedAccount $activateAccount,
    ): RedirectResponse {
        $account = $request->user();
        if ($account === null) {
            abort(401);
        }

        try {
            $activateAccount->execute(
                account: $account,
                token: $token,
            );
        } catch (AccountAlreadyActivatedException) {
            // Ignore
        } catch (ActivationAccountMismatchException $exception) {
            abort(403, $exception->getMessage());
        }
        return redirect()
            ->intended(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
            ->with('success', 'Your account has been activated');
    }

    public function resendMail(
        Request $request,
        SendActivationEmail $sendActivationEmail,
    ): RedirectResponse {
        $account = $request->user();
        if ($account === null) {
            abort(401);
        }

        try {
            $sendActivationEmail->execute($account);
        } catch (AccountAlreadyActivatedException) {
            return redirect()->intended(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE));
        }

        return redirect()
            ->route(RoutesWebFront::FRONT_ACTIVATE)
            ->with('success', 'An activation email has been sent to '.$account->email.'.');
    }
}
