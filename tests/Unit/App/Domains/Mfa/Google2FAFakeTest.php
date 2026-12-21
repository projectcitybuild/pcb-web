<?php

namespace Tests\Unit\App\Domains\Mfa;

use App\Domains\Mfa\Exceptions\Dangerous2FABypassException;
use App\Domains\Mfa\Google2FAFake;

it('refuses to verify any code unless both debug mode and the bypass are enabled', function (bool $debug, bool $bypass) {
    config(['app.debug' => $debug, 'auth.totp.bypass' => $bypass]);

    expect(fn () => (new Google2FAFake)->verifyKeyNewer('secret', '0000', 1234))
        ->toThrow(Dangerous2FABypassException::class);
})->with([
    'bypass enabled outside debug mode' => [false, true],
    'debug mode without bypass' => [true, false],
    'neither enabled' => [false, false],
]);

it('accepts the bypass code 0000', function () {
    config(['app.debug' => true, 'auth.totp.bypass' => true]);

    expect((new Google2FAFake)->verifyKeyNewer('secret', '0000', 1234))->toBeInt();
});

it('rejects a code other than the bypass code', function () {
    config(['app.debug' => true, 'auth.totp.bypass' => true]);

    expect((new Google2FAFake)->verifyKeyNewer('secret', '5678', 1234))->toBeFalse();
});
