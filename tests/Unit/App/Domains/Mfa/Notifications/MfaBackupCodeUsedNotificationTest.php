<?php

use App\Domains\Mfa\Notifications\MfaBackupCodeUsedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('warns that the backup code was used and 2FA is now disabled', function () {
    $mail = (new MfaBackupCodeUsedNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your 2FA Backup Code Was Used')
        ->and($mail->introLines)->toBe([
            'Your 2FA backup code was used, 2FA has been disabled on your account.',
            'If this wasn\'t you, please speak to a member of PCB staff immediately.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MfaBackupCodeUsedNotification);

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
