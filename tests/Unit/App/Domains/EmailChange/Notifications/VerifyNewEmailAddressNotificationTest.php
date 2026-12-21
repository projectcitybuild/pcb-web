<?php

use App\Domains\EmailChange\Notifications\VerifyNewEmailAddressNotification;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

it('links to the confirmation URL and states the expiry time', function () {
    $mail = (new VerifyNewEmailAddressNotification(
        confirmLink: 'https://example.com/account/settings/email/confirm?token=abc&signature=def',
        expiryTimeInMins: 20,
    ))->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Confirm Email Address Change')
        ->and($mail->actionText)->toBe('Yes, use this email address')
        ->and($mail->actionUrl)->toBe('https://example.com/account/settings/email/confirm?token=abc&signature=def')
        ->and($mail->outroLines)->toContain('The above link will expire in 20 minutes.');
});

it('renders the confirmation URL as an HTML-escaped link', function () {
    $html = (string) (new VerifyNewEmailAddressNotification(
        confirmLink: 'https://example.com/confirm?token=abc&signature=def',
        expiryTimeInMins: 20,
    ))->toMail(new AnonymousNotifiable)->render();

    expect($html)
        ->toContain('href="https://example.com/confirm?token=abc&amp;signature=def"')
        ->toContain('The above link will expire in 20 minutes.');
});

it('delivers the mail to the routed address', function () {
    Event::fake([MessageSent::class]);

    Notification::route('mail', 'new@example.com')->notifyNow(new VerifyNewEmailAddressNotification(
        confirmLink: 'https://example.com/confirm',
        expiryTimeInMins: 20,
    ));

    Event::assertDispatched(MessageSent::class, fn (MessageSent $event) => $event->message->getTo()[0]->getAddress() === 'new@example.com'
        && $event->message->getSubject() === 'Confirm Email Address Change');
});
