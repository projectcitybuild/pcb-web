<?php

namespace App\Domains\Mfa;

use App\Domains\Mfa\Exceptions\Dangerous2FABypassException;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use PragmaRX\Google2FA\Google2FA;

class MfaServiceProvider extends ServiceProvider
{
    /**
     * @throws Dangerous2FABypassException if debug mode or the TOTP bypass is enabled in production
     */
    public function register()
    {
        if ($this->app->isProduction() && (config('app.debug') === true || config('auth.totp.bypass') === true)) {
            throw new Dangerous2FABypassException('APP_DEBUG and TOTP_BYPASS must both be false in production.');
        }

        if (config('auth.totp.bypass')) {
            $this->app->bind(abstract: Google2FA::class, concrete: Google2FAFake::class);
        }
    }
}
