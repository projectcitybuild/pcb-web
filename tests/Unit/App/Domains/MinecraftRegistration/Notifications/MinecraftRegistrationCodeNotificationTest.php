<?php

use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCodeNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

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

it('queues the mail on the interactive queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MinecraftRegistrationCodeNotification('ABC123'));

    Queue::assertPushedOn('interactive', SendQueuedNotifications::class);
});
