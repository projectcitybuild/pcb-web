<?php

use App\Domains\Mfa\Exceptions\Dangerous2FABypassException;
use App\Domains\Mfa\Google2FAFake;
use App\Domains\Mfa\MfaServiceProvider;
use PragmaRX\Google2FA\Google2FA;

it('throws in production when debug mode is enabled', function () {
    $this->app->instance('env', 'production');
    $this->setTemporaryConfig('app.debug', true);
    $this->setTemporaryConfig('auth.totp.bypass', false);

    $this->expectException(Dangerous2FABypassException::class);
    (new MfaServiceProvider($this->app))->register();
});

it('throws in production when the TOTP bypass is enabled', function () {
    $this->app->instance('env', 'production');
    $this->setTemporaryConfig('app.debug', false);
    $this->setTemporaryConfig('auth.totp.bypass', true);

    $this->expectException(Dangerous2FABypassException::class);
    (new MfaServiceProvider($this->app))->register();
});

it('allows the bypass outside production', function () {
    $this->app->instance('env', 'local');
    $this->setTemporaryConfig('app.debug', true);
    $this->setTemporaryConfig('auth.totp.bypass', true);

    (new MfaServiceProvider($this->app))->register();

    expect($this->app->make(Google2FA::class))->toBeInstanceOf(Google2FAFake::class);
});

it('keeps the real TOTP verifier when the bypass is disabled', function () {
    $this->app->instance('env', 'local');
    $this->setTemporaryConfig('app.debug', true);
    $this->setTemporaryConfig('auth.totp.bypass', false);

    (new MfaServiceProvider($this->app))->register();

    expect($this->app->make(Google2FA::class))->not->toBeInstanceOf(Google2FAFake::class);
});
