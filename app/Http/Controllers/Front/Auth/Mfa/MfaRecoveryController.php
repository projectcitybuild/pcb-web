<?php

namespace App\Http\Controllers\Front\Auth\Mfa;

use App\Domains\Login\UseCases\LogoutAccount;
use App\Domains\Mfa\Notifications\MfaBackupCodeUsedNotification;
use App\Http\Controllers\WebController;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class MfaRecoveryController extends WebController
{
    public function show(Request $request): View
    {
        return view('front.pages.auth.mfa.recover');
    }

    public function destroy(Request $request, LogoutAccount $logoutService): RedirectResponse
    {
        $validated = $request->validate([
            'backup_code' => ['required', 'string'],
        ]);

        $backupCode = Crypt::decryptString($request->user()->totp_backup_code);

        if (! hash_equals($backupCode, $validated['backup_code'])) {
            return back()->withErrors([
                'backup_code' => 'Your backup code is incorrect, please try again',
            ]);
        }

        $request->user()->resetTotp();
        $request->user()->save();
        $request->user()->notify(new MfaBackupCodeUsedNotification);
        $logoutService->execute();

        return redirect()
            ->route(RoutesWebFront::FRONT_LOGIN)
            ->with('success', 'MFA removed. Please login again');
    }
}
