<?php

use App\Core\Utilities\Redact;

it('keeps the first character and domain and masks the rest of the name', function (string $email, string $expected) {
    expect(Redact::email($email))->toBe($expected);
})->with([
    'long name' => ['john.doe@example.com', 'j*******@example.com'],
    'four character name' => ['abcd@example.org', 'a***@example.org'],
    'two character name padded to three asterisks' => ['ab@example.com', 'a***@example.com'],
    'single character name padded to three asterisks' => ['x@domain.com', 'x***@domain.com'],
    'name containing an at sign' => ['"a@b"@example.com', '"****@example.com'],
    'value without an at sign masked entirely after its first character' => ['not-an-email', 'n***********'],
]);

it('returns an empty string for an empty email', function () {
    expect(Redact::email(''))->toBe('');
});
