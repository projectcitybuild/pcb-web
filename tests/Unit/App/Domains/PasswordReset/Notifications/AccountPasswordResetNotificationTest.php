<?php

use App\Domains\PasswordReset\Notifications\AccountPasswordResetNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('links to the password reset URL and states the expiry time', function () {
    $mail = (new AccountPasswordResetNotification(
        passwordResetURL: 'https://example.com/password-reset?token=abc&signature=def',
    ))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Password Reset Confirmation')
        ->and($mail->actionText)->toBe('Reset Your Password')
        ->and($mail->actionUrl)->toBe('https://example.com/password-reset?token=abc&signature=def')
        ->and($mail->outroLines)->toBe([
            'If you did not request this, you can safely ignore this email.',
            'Please note that this link will expire in 20 minutes.',
        ]);
});

it('renders the password reset URL as an HTML-escaped link', function () {
    $html = (string) (new AccountPasswordResetNotification(
        passwordResetURL: 'https://example.com/password-reset?token=abc&signature=def',
    ))->toMail(new AnonymousNotifiable)->render();

    expect($html)->toContain('href="https://example.com/password-reset?token=abc&amp;signature=def"');
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')
        ->notify(new AccountPasswordResetNotification(passwordResetURL: 'https://example.com/password-reset'));

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
