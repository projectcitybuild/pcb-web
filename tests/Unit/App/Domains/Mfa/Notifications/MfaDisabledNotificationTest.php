<?php

use App\Domains\Mfa\Notifications\MfaDisabledNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('warns that the account is no longer protected by 2FA', function () {
    $mail = (new MfaDisabledNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('2FA Has Been Disabled on your Account')
        ->and($mail->introLines)->toBe([
            'Your account is no longer protected by 2-factor authentication.',
            'If this wasn\'t you, please speak to a member of PCB staff immediately.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MfaDisabledNotification);

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
