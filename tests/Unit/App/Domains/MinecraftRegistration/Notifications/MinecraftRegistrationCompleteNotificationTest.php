<?php

use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCompleteNotification;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Notifications\AnonymousNotifiable;

it('links to the password reset page and the Discord invite', function () {
    config(['discord.invite_url' => 'https://discord.example.test/invite']);

    $mail = (new MinecraftRegistrationCompleteNotification)->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Your Project City Build account has been created')
        ->and($mail->greeting)->toBe('Welcome to Project City Build')
        ->and($mail->actionText)->toBe('Reset your password')
        ->and($mail->actionUrl)->toBe(route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE))
        ->and($mail->outroLines)->toContain(
            'Announcements, events and discussions happen [on our Discord](https://discord.example.test/invite) - be sure to join!',
        );
});
