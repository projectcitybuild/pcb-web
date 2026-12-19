<?php

namespace App\Domains\Login\UseCases;

use Admin9\OidcServer\Services\FreshnessSession;
use Illuminate\Support\Facades\Auth;

class LogoutAccount
{
    /**
     * Invalidates a PCB session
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

        return true;
    }
}
