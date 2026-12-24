<?php

namespace App\Domains\Login\UseCases;

use Admin9\OidcServer\Services\FreshnessSession;
use Illuminate\Support\Facades\Auth;

class LogoutAccount
{
    /**
     * Logs the account out and discards its session data and CSRF token
     *
     * @return bool Whether logout was successful
     */
    public function execute(): bool
    {
        if (! Auth::check()) {
            return false;
        }

        // The OIDC logout listener reads this state and throws if its atomic record has expired.
        // Logging out ends every authentication it tracks, so discard it first.
        session()->forget(FreshnessSession::KEY);

        Auth::logout();

        // Prevent session fixation
        // https://laravel.com/docs/authentication#logging-out
        session()->invalidate();
        session()->regenerateToken();

        return true;
    }
}
