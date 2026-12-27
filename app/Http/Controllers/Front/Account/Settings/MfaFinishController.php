<?php

namespace App\Http\Controllers\Front\Account\Settings;

use App\Domains\Mfa\Notifications\MfaEnabledNotification;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class MfaFinishController extends WebController
{
    public function __construct(
        private readonly Google2FA $google2FA,
    ) {}

    public function __invoke(Request $request): RedirectResponse
    {
        if ($request->user()->is_totp_enabled) {
            abort(403);
        }

        $request->validate([
            'backup_saved' => 'accepted',
            'code' => 'required',
        ]);

        // A null previous timestamp makes verifyKeyNewer() return true instead of the matched time step,
        // which would be stored and let the same code be replayed, so 0 is passed instead.
        $keyTimestamp = $this->google2FA->verifyKeyNewer(
            Crypt::decryptString($request->user()->totp_secret),
            $request->code,
            $request->user()->totp_last_used ?? 0
        );

        // Check validity of code
        if ($keyTimestamp === false) {
            throw ValidationException::withMessages([
                'code' => ['This code isn\'t valid'],
            ]);
        }

        $request->user()->is_totp_enabled = true;
        $request->user()->totp_last_used = $keyTimestamp;
        // Devices that were remembered with only a password have to log in again
        $request->user()->remember_token = null;
        $request->user()->save();

        $request->user()->notify(new MfaEnabledNotification);

        return redirect()
            ->route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA)
            ->with(['success' => '2FA has successfully been enabled on your account']);
    }
}
