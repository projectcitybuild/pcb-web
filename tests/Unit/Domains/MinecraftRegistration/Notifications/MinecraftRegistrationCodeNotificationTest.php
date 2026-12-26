<?php

use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCodeNotification;
use Illuminate\Notifications\AnonymousNotifiable;

it('shows the registration code and when it expires', function () {
    $mail = (new MinecraftRegistrationCodeNotification('ABC123'))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Activate Your PCB Account')
        ->and($mail->introLines)->toBe([
            'Use the below code to activate your account.',
            '# ABC123',
            'The above code will expire in 1 hour.',
            'Didn\'t sign up? You can safely ignore this email.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});
