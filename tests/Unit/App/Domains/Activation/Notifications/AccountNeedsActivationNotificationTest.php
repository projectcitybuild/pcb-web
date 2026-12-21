<?php

use App\Domains\Activation\Notifications\AccountNeedsActivationNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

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

it('renders the activation URL as an HTML-escaped link', function () {
    $html = (string) (new AccountNeedsActivationNotification(
        activationURL: 'https://example.com/activate?token=abc&signature=def',
    ))->toMail(new AnonymousNotifiable)->render();

    expect($html)->toContain('href="https://example.com/activate?token=abc&amp;signature=def"');
});

it('queues the mail on the interactive queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')
        ->notify(new AccountNeedsActivationNotification(activationURL: 'https://example.com/activate'));

    Queue::assertPushedOn('interactive', SendQueuedNotifications::class);
});
