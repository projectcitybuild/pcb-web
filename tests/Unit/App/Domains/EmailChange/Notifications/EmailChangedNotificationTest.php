<?php

use App\Domains\EmailChange\Notifications\EmailChangedNotification;
use Illuminate\Notifications\AnonymousNotifiable;

it('tells the old address which address the account was changed to', function () {
    $mail = (new EmailChangedNotification(newEmail: 'new@example.com'))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your email address was changed')
        ->and($mail->introLines)->toBe([
            'Your account\'s email address was changed to new@example.com.',
            'If this was not you, please reach out to us immediately as your account may have been compromised.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('escapes the new email address in the rendered mail', function () {
    $html = (string) (new EmailChangedNotification(newEmail: '"<script>alert(1)</script>"@example.com'))
        ->toMail(new AnonymousNotifiable)
        ->render();

    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
});
