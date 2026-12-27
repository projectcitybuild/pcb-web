<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Domains\EmailChange\Notifications\EmailChangedNotification;
use App\Domains\EmailChange\Notifications\VerifyNewEmailAddressNotification;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\EmailChange;
use App\Models\PasswordReset;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Support\AccountSettingsTestActions;

uses(AccountSettingsTestActions::class);

function emailChangeConfirmUrl(string $token): string
{
    return URL::signedRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_UPDATE, ['token' => $token]);
}

describe('requesting an email change', function () {
    it('redirects a guest to login without storing a request', function () {
        Notification::fake();

        $this->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_VERIFY), ['email' => 'new@example.com'])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    });

    it('redirects an account with a pending MFA challenge to the MFA prompt', function () {
        Notification::fake();
        $account = Account::factory()->hasFinishedTotp()->create();

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_VERIFY), ['email' => 'new@example.com'])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN_MFA);

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    });

    it('stores a pending change that expires in 20 minutes and emails the new address', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->passwordHashed()->create(['email' => 'old@example.com']);

        $this->from(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL))
            ->submitEmailChange($account, 'new@example.com')
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHas('success', 'A verification email has been sent to your new email address with a link to complete the email address update');

        $this->assertDatabaseHas(EmailChange::tableName(), [
            'account_id' => $account->id,
            'email' => 'new@example.com',
            'expires_at' => '2026-01-01 12:20:00',
        ]);
        expect($account->refresh()->email)->toBe('old@example.com');
        Notification::assertSentOnDemand(
            VerifyNewEmailAddressNotification::class,
            fn ($notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'new@example.com',
        );
        Notification::assertNotSentTo($account, VerifyNewEmailAddressNotification::class);
    });

    it('replaces an earlier pending request so its link stops working', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();
        $earlierRequest = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'earlier@example.com',
        ]);

        $this->submitEmailChange($account, 'later@example.com')
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($earlierRequest);
        $this->assertDatabaseCount(EmailChange::tableName(), 1);

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($earlierRequest->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHasErrors(['error' => 'Invalid or expired link']);
        expect($account->refresh()->email)->not->toBe('earlier@example.com');
    });

    it('does not replace pending requests belonging to other accounts', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();
        $otherAccountsRequest = EmailChange::factory()->create([
            'account_id' => Account::factory()->create()->id,
        ]);

        $this->submitEmailChange($account, 'new@example.com')
            ->assertSessionHasNoErrors();

        $this->assertModelExists($otherAccountsRequest);
    });

    it('rejects an invalid email address', function (?string $email, string $message) {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();

        $this->submitEmailChange($account, $email ?? '')
            ->assertSessionHasErrors(['email' => $message]);

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    })->with([
        'empty' => [null, 'The email field is required.'],
        'malformed' => ['not-an-email', 'The email must be a valid email address.'],
        'with accents' => ['new@exámple.com', 'The email must not contain accents or other special characters.'],
    ]);

    it('does not send a link without the current password', function (string $password) {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();

        $this->submitEmailChange($account, 'new@example.com', $password)
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    })->with(['', 'wrong_password_1']);

    it('limits how often the password can be guessed', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();
        foreach (range(1, 6) as $attempt) {
            $this->submitEmailChange($account, 'new@example.com', 'wrong_password_1')->assertRedirect();
        }

        $this->submitEmailChange($account, 'new@example.com')->assertTooManyRequests();

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
    });

    it('rejects an email address already used by another account', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();
        $otherAccount = Account::factory()->create();

        $this->submitEmailChange($account, $otherAccount->email)
            ->assertSessionHasErrors(['email' => 'This email address is already in use']);

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    });

    it('rejects the account\'s current email address', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create();

        $this->submitEmailChange($account, $account->email)
            ->assertSessionHasErrors(['email' => 'You are already using this email address']);

        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertNothingSent();
    });
});

describe('confirming an email change', function () {
    it('updates the email using the link sent to the new address and tells the old address', function () {
        Notification::fake();
        $account = Account::factory()->passwordHashed()->create(['email' => 'old@example.com']);
        $this->submitEmailChange($account, 'new@example.com');
        $confirmLink = null;
        Notification::assertSentOnDemand(
            VerifyNewEmailAddressNotification::class,
            function (VerifyNewEmailAddressNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$confirmLink) {
                $confirmLink = $notification->toMail($notifiable)->actionUrl;

                return true;
            },
        );

        $this->actingAs($account)
            ->get($confirmLink)
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHas('success', 'Your email address has been updated');

        expect($account->refresh()->email)->toBe('new@example.com');
        $this->assertDatabaseCount(EmailChange::tableName(), 0);
        Notification::assertSentOnDemand(
            EmailChangedNotification::class,
            fn (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'old@example.com'
                && str_contains(implode(' ', $notification->toMail($notifiable)->introLines), 'new@example.com'),
        );
    });

    it('invalidates password reset links sent to the old address', function () {
        Notification::fake();
        $this->freezeTime();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $reset = PasswordReset::factory()->create([
            'email' => 'old@example.com',
            'account_id' => $account->id,
            'expires_at' => now()->addMinutes(20),
        ]);
        $otherAccountsReset = PasswordReset::factory()->create([
            'account_id' => Account::factory()->create()->id,
            'expires_at' => now()->addMinutes(20),
        ]);
        $emailChange = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'new@example.com',
            'expires_at' => now()->addMinutes(20),
        ]);

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($emailChange->token))
            ->assertSessionHas('success', 'Your email address has been updated');

        $this->assertDatabaseHas(PasswordReset::tableName(), ['id' => $reset->id, 'expires_at' => now()->toDateTimeString()]);
        $this->assertDatabaseHas(PasswordReset::tableName(), [
            'id' => $otherAccountsReset->id,
            'expires_at' => now()->addMinutes(20)->toDateTimeString(),
        ]);
    });

    it('rejects the change when another account has taken the address since it was requested', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $emailChange = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'new@example.com',
            'expires_at' => now()->addMinutes(20),
        ]);
        Account::factory()->create(['email' => 'NEW@example.com']);

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($emailChange->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHasErrors(['error' => 'This email address is already in use']);

        expect($account->refresh()->email)->toBe('old@example.com');
        $this->assertModelMissing($emailChange);
        Notification::assertNothingSent();
    });

    it('rejects a signed link without a token', function () {
        $account = Account::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($account)
            ->get(URL::signedRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_UPDATE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHasErrors(['error' => 'Invalid or expired link']);

        expect($account->refresh()->email)->toBe('old@example.com');
    });

    it('rejects a link that has expired', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'new@example.com',
            'expires_at' => '2026-01-01 12:20:00',
        ]);
        $this->travelTo('2026-01-01 12:20:00');

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($request->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHasErrors(['error' => 'Invalid or expired link']);

        expect($account->refresh()->email)->toBe('old@example.com');
        Notification::assertNothingSent();
    });

    it('accepts a link just before it expires', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'new@example.com',
            'expires_at' => '2026-01-01 12:20:00',
        ]);
        $this->travelTo('2026-01-01 12:19:59');

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($request->token))
            ->assertSessionHasNoErrors();

        expect($account->refresh()->email)->toBe('new@example.com');
    });

    it('rejects a signed link whose token matches no request', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl('unknown-token'))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL)
            ->assertSessionHasErrors(['error' => 'Invalid or expired link']);

        expect($account->refresh()->email)->toBe('old@example.com');
        Notification::assertNothingSent();
    });

    it('rejects a link whose token was altered after signing', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create(['account_id' => $account->id]);
        $tamperedLink = str_replace(
            'token='.$request->token,
            'token='.$request->token.'x',
            emailChangeConfirmUrl($request->token),
        );

        $this->actingAs($account)
            ->get($tamperedLink)
            ->assertForbidden();

        expect($account->refresh()->email)->toBe('old@example.com');
        $this->assertModelExists($request);
        Notification::assertNothingSent();
    });

    it('rejects an unsigned link even with a valid token', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create(['account_id' => $account->id]);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL_UPDATE, ['token' => $request->token]))
            ->assertForbidden();

        expect($account->refresh()->email)->toBe('old@example.com');
        $this->assertModelExists($request);
    });

    it('forbids another account from using the link', function () {
        Notification::fake();
        $owner = Account::factory()->create(['email' => 'owner@example.com']);
        $intruder = Account::factory()->create(['email' => 'intruder@example.com']);
        $request = EmailChange::factory()->create([
            'account_id' => $owner->id,
            'email' => 'new@example.com',
        ]);

        $this->actingAs($intruder)
            ->get(emailChangeConfirmUrl($request->token))
            ->assertForbidden();

        expect($owner->refresh()->email)->toBe('owner@example.com')
            ->and($intruder->refresh()->email)->toBe('intruder@example.com');
        $this->assertModelExists($request);
        Notification::assertNothingSent();
    });

    it('redirects a guest to login without using the link', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create(['account_id' => $account->id]);

        $this->get(emailChangeConfirmUrl($request->token))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        expect($account->refresh()->email)->toBe('old@example.com');
        $this->assertModelExists($request);
    });

    it('cannot be used a second time', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'old@example.com']);
        $request = EmailChange::factory()->create([
            'account_id' => $account->id,
            'email' => 'new@example.com',
        ]);
        $this->actingAs($account)->get(emailChangeConfirmUrl($request->token));
        $account->update(['email' => 'changed-again@example.com']);

        $this->actingAs($account)
            ->get(emailChangeConfirmUrl($request->token))
            ->assertSessionHasErrors(['error' => 'Invalid or expired link']);

        expect($account->refresh()->email)->toBe('changed-again@example.com');
    });
});
