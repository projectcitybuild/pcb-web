<?php

use App\Core\Utilities\SecureTokenGenerator;

it('generates a different 64 character hex token on each call by default', function () {
    $tokenGenerator = new SecureTokenGenerator;

    $first = $tokenGenerator->make();
    $second = $tokenGenerator->make();

    expect($first)->toMatch('/^[0-9a-f]{64}$/')
        ->and($second)->toMatch('/^[0-9a-f]{64}$/')
        ->and($first)->not->toBe($second);
});
