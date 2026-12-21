<?php

use App\Domains\Mfa\Notifications\MfaEnabledNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('confirms that 2FA was enabled', function () {
    $mail = (new MfaEnabledNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('2FA Has Been Enabled on your Account')
        ->and($mail->introLines)->toBe([
            '2-factor authentication has been enabled on your account.',
            'If this wasn\'t you, please speak to a member of PCB staff immediately.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MfaEnabledNotification);

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
