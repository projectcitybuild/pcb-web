<?php

use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCompleteNotification;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('links to the password reset page and the Discord invite', function () {
    config(['discord.invite_url' => 'https://discord.example.test/invite']);

    $mail = (new MinecraftRegistrationCompleteNotification(name: 'Builder'))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your Project City Build account has been created')
        ->and($mail->greeting)->toBe('Welcome to Project City Build')
        ->and($mail->actionText)->toBe('Reset your password')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE))
        ->and($mail->outroLines)->toContain(
            'Announcements, events and discussions happen [on our Discord](https://discord.example.test/invite) - be sure to join!',
        );
});

it('queues the mail on the interactive queue', function () {
    Queue::fake([SendQueuedNotifications::class]);

    Notification::route('mail', 'player@example.com')->notify(new MinecraftRegistrationCompleteNotification(name: 'Builder'));

    Queue::assertPushedOn('interactive', SendQueuedNotifications::class);
});
