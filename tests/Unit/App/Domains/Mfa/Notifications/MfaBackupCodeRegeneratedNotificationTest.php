<?php

use App\Domains\Mfa\Notifications\MfaBackupCodeRegeneratedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('warns that the old backup code no longer works', function () {
    $mail = (new MfaBackupCodeRegeneratedNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your 2FA Backup Code Was Regenerated')
        ->and($mail->introLines)->toBe([
            'Your 2FA backup code was regenerated, your old backup code will no longer work.',
            'If this wasn\'t you, please speak to a member of PCB staff immediately.',
        ])
        ->and($mail->actionUrl)->toBeNull();
});

it('queues the mail on the critical queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MfaBackupCodeRegeneratedNotification);

    Queue::assertPushedOn('critical', SendQueuedNotifications::class);
});
