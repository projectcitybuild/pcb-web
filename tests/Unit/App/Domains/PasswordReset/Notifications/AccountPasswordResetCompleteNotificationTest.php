<?php

use App\Domains\PasswordReset\Notifications\AccountPasswordResetCompleteNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('warns that the password was changed', function () {
    $mail = (new AccountPasswordResetCompleteNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your Password Has Been Reset')
        ->and($mail->introLines)->toBe([
            'Your account password has just been changed.',
            'If you were not expecting this, please contact a staff member immediately.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new AccountPasswordResetCompleteNotification);

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
