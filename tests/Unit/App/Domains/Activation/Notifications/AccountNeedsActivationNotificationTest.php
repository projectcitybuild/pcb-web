<?php

use App\Domains\Activation\Notifications\AccountNeedsActivationNotification;
use Illuminate\Notifications\AnonymousNotifiable;

it('links to the activation URL and states the expiry time', function () {
    $mail = (new AccountNeedsActivationNotification(
        activationURL: 'https://example.com/activate?token=abc&signature=def',
    ))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Activate Your PCB Account')
        ->and($mail->actionText)->toBe('Activate Account')
        ->and($mail->actionUrl)->toBe('https://example.com/activate?token=abc&signature=def')
        ->and($mail->outroLines)->toBe([
            'Please note that this link will expire in 24 hours.',
            'Didn\'t sign up? You can safely ignore this email.',
        ]);
});
