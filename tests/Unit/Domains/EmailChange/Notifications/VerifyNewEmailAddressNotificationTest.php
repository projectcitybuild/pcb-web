<?php

use App\Domains\EmailChange\Notifications\VerifyNewEmailAddressNotification;
use Illuminate\Notifications\AnonymousNotifiable;

it('links to the confirmation URL and states the expiry time', function () {
    $mail = (new VerifyNewEmailAddressNotification(
        confirmLink: 'https://example.com/account/settings/email/confirm?token=abc&signature=def',
        expiryTimeInMins: 20,
    ))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Confirm Email Address Change')
        ->and($mail->actionText)->toBe('Yes, use this email address')
        ->and($mail->actionUrl)->toBe('https://example.com/account/settings/email/confirm?token=abc&signature=def')
        ->and($mail->outroLines)->toContain('The above link will expire in 20 minutes.');
});
