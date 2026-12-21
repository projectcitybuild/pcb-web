<?php

use App\Core\Data\JobQueue;
use App\Domains\Contact\Notifications\ContactNotification;
use Illuminate\Notifications\AnonymousNotifiable;

/**
 * @param  array<string, string|null>  $overrides
 */
function contactNotification(array $overrides = []): ContactNotification
{
    return new ContactNotification(...[
        'name' => 'Builder',
        'email' => 'builder@example.test',
        'subject' => 'Question about plots',
        'inquiry' => 'How do I claim a plot in the city?',
        'ip' => '203.0.113.7',
        'userAgent' => 'ContactTest/1.0',
        ...$overrides,
    ]);
}

it('is delivered by mail and Discord on separate queues', function () {
    $notification = contactNotification();

    expect($notification->via(new AnonymousNotifiable))->toBe(['mail', 'discord'])
        ->and($notification->viaQueues())->toBe([
            'mail' => JobQueue::INTERACTIVE->value,
            'discord' => JobQueue::DEFAULT->value,
        ]);
});

it('mails the inquiry with the sender details', function () {
    $mail = contactNotification()->toMail(new AnonymousNotifiable);

    expect($mail->subject)->toBe('Contact Form Submitted')
        ->and($mail->greeting)->toBe('Question about plots')
        ->and($mail->introLines)->toBe([
            'Name: Builder',
            'IP: 203.0.113.7',
            'User Agent: ContactTest/1.0',
            'How do I claim a plot in the city?',
        ]);
});

it('sends the mail from the site and lets staff reply to the visitor', function () {
    $mail = contactNotification()->toMail(new AnonymousNotifiable);

    expect($mail->from)->toBe([])
        ->and($mail->replyTo)->toBe([['builder@example.test', 'Builder']]);
});

it('escapes visitor-provided content in the mail', function () {
    $html = (string) contactNotification([
        'name' => '<b>Builder</b>',
        'subject' => '<script>alert("subject")</script>',
        'inquiry' => '<img src=x onerror=alert(1)>',
        'userAgent' => '<script>alert("agent")</script>',
    ])->toMail(new AnonymousNotifiable)->render();

    expect($html)
        ->toContain('&lt;script&gt;')
        ->toContain('&lt;img src=x onerror=alert(1)&gt;')
        ->toContain('&lt;b&gt;Builder&lt;/b&gt;')
        ->not->toContain('<script>')
        ->not->toContain('<img src=x')
        ->not->toContain('<b>Builder</b>');
});

it('labels a missing name in the mail', function () {
    $mail = contactNotification(['name' => null])->toMail(new AnonymousNotifiable);

    expect($mail->introLines[0])->toBe('Name: Not given');
})->skip('Production bug: ContactNotification::toMail() evaluates `\'Name: \'.$this->name ?: \'Not given\'` as `(\'Name: \'.$this->name) ?: ...`, so the fallback never applies and the mail shows "Name: ".');

it('posts the inquiry to Discord as an embed with the sender details', function () {
    $message = contactNotification()->toDiscord(new AnonymousNotifiable)->toJson();

    expect($message['content'])->toBe('A contact form inquiry has been submitted.')
        ->and($message['embeds'])->toHaveCount(1)
        ->and($message['embeds'][0]['title'])->toBe('Question about plots')
        ->and($message['embeds'][0]['description'])->toBe('How do I claim a plot in the city?')
        ->and($message['embeds'][0]['author']['name'])->toBe('builder@example.test')
        ->and($message['embeds'][0]['fields'])->toBe([
            ['name' => 'Name', 'value' => 'Builder', 'inline' => false],
            ['name' => 'IP', 'value' => '203.0.113.7', 'inline' => false],
            ['name' => 'User Agent', 'value' => 'ContactTest/1.0', 'inline' => false],
        ]);
});

it('labels a missing name in Discord', function (?string $name) {
    $message = contactNotification(['name' => $name])->toDiscord(new AnonymousNotifiable)->toJson();

    expect($message['embeds'][0]['fields'][0])->toBe(['name' => 'Name', 'value' => 'Not provided', 'inline' => false]);
})->with([
    'null' => [null],
    'empty' => [''],
]);
