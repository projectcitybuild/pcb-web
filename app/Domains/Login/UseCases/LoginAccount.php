<?php

namespace App\Domains\Login\UseCases;

use App\Domains\Login\Data\LoginCredentials;
use App\Domains\Login\Exceptions\InvalidLoginCredentialsException;
use App\Http\Middleware\MfaAuthenticated;
use App\Models\Account;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class LoginAccount
{
    /**
     * @throws InvalidLoginCredentialsException if email or password is incorrect
     */
    public function execute(
        LoginCredentials $credentials,
        bool $shouldRemember,
        string $ip
    ): Account {
        if (! Auth::validate(credentials: $credentials->toArray())) {
            throw new InvalidLoginCredentialsException;
        }

        $account = Account::whereEmail($credentials->email)->first();
        // Deleted accounts share a placeholder email address, which must not work as a login.
        if ($account->isDeleted()) {
            throw new InvalidLoginCredentialsException;
        }
        $account->updateLastLogin($ip);

        $needsMfa = $account->is_totp_enabled;

        // A remembered login does not ask for a 2FA code again, so it has to wait until the code is accepted
        Auth::loginUsingId(
            id: $account->id,
            remember: $shouldRemember && ! $needsMfa,
        );

        Session::forget([MfaAuthenticated::NEEDS_MFA_KEY, MfaAuthenticated::REMEMBER_KEY]);

        // Check if the user needs to complete 2FA
        if ($needsMfa) {
            Session::put(MfaAuthenticated::NEEDS_MFA_KEY, 'true');
            Session::put(MfaAuthenticated::REMEMBER_KEY, $shouldRemember);
        }

        return $account;
    }
}
