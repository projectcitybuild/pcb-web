<?php

use App\Domains\Captcha\Validator\CaptchaValidator;
use App\Domains\Contact\Notifications\ContactNotification;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

function fakeContactCaptcha(bool $passes = true): void
{
    app()->instance(CaptchaValidator::class, new class($passes) implements CaptchaValidator
    {
        public function __construct(private bool $passes) {}

        public function passed(?string $token, string $ip): bool
        {
            return $this->passes;
        }
    });
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function contactSubmission(array $overrides = []): array
{
    return [
        'name' => 'Builder',
        'email' => 'builder@example.test',
        'subject' => 'Question about plots',
        'inquiry' => 'How do I claim a plot in the city?',
        'captcha-response' => 'captcha-token',
        'details' => '',
        ...$overrides,
    ];
}

function configureContactRecipients(): void
{
    config([
        'discord.webhook_contact_channel' => 'https://discord.test/api/webhooks/contact',
        'mail.admin_email' => 'admin@example.test',
    ]);
}

it('shows the contact form', function () {
    $this->get(route(RoutesWebFront::FRONT_CONTACT))
        ->assertOk()
        ->assertSee('action="'.route(RoutesWebFront::FRONT_CONTACT_SUBMIT).'"', false)
        ->assertSee('name="inquiry"', false);
});

it('sends the inquiry to the staff Discord channel and the admin inbox', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    $response = $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission(), [
        'User-Agent' => 'ContactTest/1.0',
    ]);

    $response->assertRedirect(route(RoutesWebFront::FRONT_CONTACT))
        ->assertSessionHas('success', 'Your inquiry has been submitted. Thank you');
    Notification::assertSentOnDemandTimes(ContactNotification::class, 2);
    Notification::assertSentOnDemand(
        ContactNotification::class,
        fn (ContactNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes === ['discord' => 'https://discord.test/api/webhooks/contact'],
    );
    Notification::assertSentOnDemand(
        ContactNotification::class,
        function (ContactNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes === ['mail' => 'admin@example.test']
                && $mail->greeting === 'Question about plots'
                && in_array('How do I claim a plot in the city?', $mail->introLines, true)
                && in_array('User Agent: ContactTest/1.0', $mail->introLines, true)
                && in_array('IP: 127.0.0.1', $mail->introLines, true);
        },
    );
});

it('shows the success message after submitting', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    $this->followingRedirects()
        ->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())
        ->assertOk()
        ->assertSee('Your inquiry has been submitted. Thank you');
});

it('rejects an invalid inquiry without notifying staff', function (array $overrides, string $field, string $message) {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission($overrides))
        ->assertRedirect()
        ->assertSessionHasErrors([$field => $message]);

    Notification::assertNothingSent();
})->with([
    'missing email' => [['email' => ''], 'email', 'The email field is required.'],
    'invalid email' => [['email' => 'not-an-email'], 'email', 'The email must be a valid email address.'],
    'missing subject' => [['subject' => ''], 'subject', 'The subject field is required.'],
    'subject over 100 characters' => [['subject' => str_repeat('a', 101)], 'subject', 'The subject may not be greater than 100 characters.'],
    'missing inquiry' => [['inquiry' => ''], 'inquiry', 'The inquiry field is required.'],
    'inquiry under 10 characters' => [['inquiry' => 'Too short'], 'inquiry', 'The inquiry must be at least 10 characters.'],
    'inquiry over 2000 characters' => [['inquiry' => str_repeat('a', 2001)], 'inquiry', 'The inquiry may not be greater than 2000 characters.'],
    'name over 80 characters' => [['name' => str_repeat('a', 81)], 'name', 'The name may not be greater than 80 characters.'],
    'missing captcha' => [['captcha-response' => ''], 'captcha-response', 'The captcha-response field is required.'],
]);

it('rejects an inquiry that fails the captcha without notifying staff', function () {
    Notification::fake();
    fakeContactCaptcha(passes: false);
    configureContactRecipients();

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())
        ->assertSessionHasErrors(['captcha-response' => 'Captcha failed. Please try again']);

    Notification::assertNothingSent();
});

it('forbids submissions that fill the honeypot field', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission(['details' => 'spam bot']))
        ->assertForbidden();

    Notification::assertNothingSent();
});

it('accepts an inquiry without a name', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission(['name' => '']))
        ->assertRedirect(route(RoutesWebFront::FRONT_CONTACT))
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemandTimes(ContactNotification::class, 2);
});

it('limits each visitor to three inquiries a minute', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();

    foreach (range(1, 3) as $attempt) {
        $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())->assertRedirect();
    }

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())
        ->assertTooManyRequests();

    Notification::assertSentOnDemandTimes(ContactNotification::class, 6);
});

it('fails without notifying anyone when the staff Discord channel is not configured', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();
    config(['discord.webhook_contact_channel' => null]);

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())
        ->assertInternalServerError();

    Notification::assertNothingSent();
});

it('fails without notifying anyone when the admin email is not configured', function () {
    Notification::fake();
    fakeContactCaptcha();
    configureContactRecipients();
    config(['mail.admin_email' => null]);

    $this->post(route(RoutesWebFront::FRONT_CONTACT_SUBMIT), contactSubmission())
        ->assertInternalServerError();

    Notification::assertNothingSent();
});
