<?php

namespace App\Http\Controllers\Front\Auth\Mfa;

use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use App\Http\Controllers\WebController;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;
use PragmaRX\Google2FA\Google2FA;

class MfaLoginGateController extends WebController
{
    public function __construct(
        private Google2FA $google2FA
    ) {}

    public function show(): View
    {
        return view('front.pages.auth.mfa.mfa');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => 'required|numeric',
        ]);

        $secret = config('auth.totp.bypass')
            ? null
            : Crypt::decryptString($request->user()->totp_secret);

        // A null previous timestamp makes verifyKeyNewer() return true instead of the matched time step,
        // which would be stored and let the same code be replayed, so 0 is passed instead.
        $keyTimestamp = $this->google2FA->verifyKeyNewer(
            $secret,
            $request->code,
            $request->user()->totp_last_used ?? 0
        );

        if ($keyTimestamp === false) {
            return back()->withErrors([
                'code' => 'This 2FA code isn\'t valid. Please try again.',
            ]);
        }

        $request->user()->totp_last_used = $keyTimestamp;
        $request->user()->save();

        Session::forget(MfaAuthenticated::NEEDS_MFA_KEY);
        if (Session::pull(MfaAuthenticated::REMEMBER_KEY, false)) {
            Auth::login($request->user(), remember: true);
        }
        $request->session()->regenerate(true);
        app(AuthenticationRecorder::class)->markAuthenticated('web', $request->user());

        return redirect()->intended(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE));
    }
}
