<?php

use App\Core\Utilities\SecureTokenGenerator;
use App\Domains\PasswordReset\Notifications\AccountPasswordResetCompleteNotification;
use App\Domains\PasswordReset\Notifications\AccountPasswordResetNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;

function passwordResetLink(string $token, string $expiresAt = '+20 minutes'): string
{
    return URL::temporarySignedRoute(
        RoutesWebFront::FRONT_PASSWORD_RESET_EDIT,
        now()->modify($expiresAt),
        ['token' => $token],
    );
}

describe('request form', function () {
    it('is shown to guests', function () {
        $this->get(route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE))
            ->assertOk();
    });

    it('redirects a signed-in account to its profile', function () {
        $this->actingAs(Account::factory()->create())
            ->get(route(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
    });
});

describe('requesting a reset email', function () {
    it('returns the same response whether or not the account exists', function () {
        Notification::fake();
        $account = Account::factory()->create();
        $genericMessage = 'If an account exists for that email address, password reset instructions have been sent.';

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email])
            ->assertRedirect()
            ->assertSessionHas('success', $genericMessage);

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => 'missing@foo.bar'])
            ->assertRedirect()
            ->assertSessionHas('success', $genericMessage);
    });

    it('does not send an email or save a token for an unknown account', function () {
        Notification::fake();

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => 'missing@foo.bar'])
            ->assertRedirect();

        Notification::assertNothingSent();
        $this->assertDatabaseCount(PasswordReset::tableName(), 0);
    });

    it('rejects an invalid email address', function () {
        Notification::fake();

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => 'not-an-email'])
            ->assertInvalid(['email' => 'The email must be a valid email address.']);

        Notification::assertNothingSent();
    });

    it('saves a token that expires in 20 minutes and emails a link signed with the same expiry', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->create();
        $this->mock(SecureTokenGenerator::class, function (MockInterface $mock) {
            $mock->shouldReceive('make')->once()->andReturn('known-token');
        });

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);

        $this->assertDatabaseHas(PasswordReset::tableName(), [
            'email' => $account->email,
            'token' => 'known-token',
            'account_id' => $account->id,
            'expires_at' => '2026-01-01 12:20:00',
        ]);
        Notification::assertSentTo(
            $account,
            AccountPasswordResetNotification::class,
            function (AccountPasswordResetNotification $notification) use ($account) {
                parse_str(parse_url($notification->toMail($account)->actionUrl, PHP_URL_QUERY), $query);

                return $query['token'] === 'known-token'
                    && (int) $query['expires'] === strtotime('2026-01-01 12:20:00 UTC');
            },
        );
    });

    it('does not send another email within the two minute resend cooldown', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->create();
        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);
        $this->travelTo('2026-01-01 12:01:59');

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);

        Notification::assertSentToTimes($account, AccountPasswordResetNotification::class, 1);
        $this->assertDatabaseCount(PasswordReset::tableName(), 1);
    });

    it('sends another email once the resend cooldown has passed', function () {
        Notification::fake();
        $this->travelTo('2026-01-01 12:00:00');
        $account = Account::factory()->create();
        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);
        $this->travelTo('2026-01-01 12:02:01');

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);

        Notification::assertSentToTimes($account, AccountPasswordResetNotification::class, 2);
    });

    it('throttles repeated requests for the same normalized email address', function () {
        Notification::fake();
        $account = Account::factory()->create();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => $account->email]);
        }

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => strtoupper(' '.$account->email.' ')])
            ->assertTooManyRequests();
    });

    it('throttles a single IP address after ten requests across email addresses', function () {
        Notification::fake();
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => "user{$attempt}@example.com"])
                ->assertRedirect();
        }

        $this->post(route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE), ['email' => 'another@example.com'])
            ->assertTooManyRequests();
    });
});

describe('opening the emailed link', function () {
    it('shows the new password form for an active token', function () {
        $reset = PasswordReset::factory()->create(['account_id' => Account::factory()->create()->id]);

        $this->get(passwordResetLink($reset->token))
            ->assertOk()
            ->assertViewHas('passwordToken', $reset->token);
    });

    it('redirects to the request form when the token has expired', function () {
        $this->travelTo('2026-01-01 12:00:00');
        $reset = PasswordReset::factory()->create([
            'account_id' => Account::factory()->create()->id,
            'expires_at' => '2026-01-01 12:00:00',
        ]);

        $this->get(passwordResetLink($reset->token, '+1 hour'))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
            ->assertSessionHasErrors(['error' => 'URL is invalid or has expired. Please try again']);
    });

    it('redirects to the request form when the token is unknown', function () {
        $this->get(passwordResetLink('unknown-token'))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
            ->assertSessionHasErrors(['error' => 'URL is invalid or has expired. Please try again']);
    });

    it('redirects to the request form when the signed link has no token', function () {
        $this->get(URL::temporarySignedRoute(RoutesWebFront::FRONT_PASSWORD_RESET_EDIT, now()->addMinutes(20)))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE)
            ->assertSessionHasErrors(['error' => 'Invalid URL. Please try again']);
    });

    it('rejects a link whose token was altered after signing', function () {
        $reset = PasswordReset::factory()->create(['account_id' => Account::factory()->create()->id]);
        $otherReset = PasswordReset::factory()->create(['account_id' => Account::factory()->create()->id]);

        $this->get(str_replace($reset->token, $otherReset->token, passwordResetLink($reset->token)))
            ->assertForbidden();
    });

    it('rejects a link after its signature has expired', function () {
        $this->travelTo('2026-01-01 12:00:00');
        $reset = PasswordReset::factory()->create(['account_id' => Account::factory()->create()->id]);
        $link = passwordResetLink($reset->token);
        $this->travelTo('2026-01-01 12:20:01');

        $this->get($link)
            ->assertForbidden();
    });
});

describe('setting a new password', function () {
    it('changes the password, consumes the token and notifies the account', function () {
        Notification::fake();
        $account = Account::factory()->create();
        $reset = PasswordReset::factory()->create(['email' => $account->email, 'account_id' => $account->id]);

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN)
            ->assertSessionHas('success', 'Your password has been reset. Please login');

        expect(Hash::check('new_password_1234', $account->refresh()->password))->toBeTrue();
        $this->assertModelMissing($reset);
        $this->assertGuest();
        Notification::assertSentTo($account, AccountPasswordResetCompleteNotification::class);
    });

    it('invalidates the account\'s other outstanding reset tokens', function () {
        Notification::fake();
        $account = Account::factory()->create();
        $usedReset = PasswordReset::factory()->create(['email' => $account->email, 'account_id' => $account->id]);
        $otherReset = PasswordReset::factory()->create(['email' => $account->email, 'account_id' => $account->id]);
        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $usedReset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ]);

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $otherReset->token,
            'password' => 'another_password_5678',
            'password_confirm' => 'another_password_5678',
        ])->assertNotFound();

        expect(Hash::check('new_password_1234', $account->refresh()->password))->toBeTrue();
    });

    it('does not touch reset tokens belonging to other accounts', function () {
        Notification::fake();
        $account = Account::factory()->create();
        $reset = PasswordReset::factory()->create(['email' => $account->email, 'account_id' => $account->id]);
        $otherAccount = Account::factory()->create();
        $otherAccountsReset = PasswordReset::factory()->create([
            'email' => $otherAccount->email,
            'account_id' => $otherAccount->id,
            'expires_at' => now()->addMinutes(20),
        ]);

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ]);

        expect($otherAccountsReset->refresh()->expires_at)->toBeGreaterThan(now());
    });

    it('resets the account that requested the token even if another account now uses its old email', function () {
        Notification::fake();
        $account = Account::factory()->create(['email' => 'shared@example.com']);
        $reset = PasswordReset::factory()->create(['email' => 'shared@example.com', 'account_id' => $account->id]);
        $account->update(['email' => 'moved@example.com']);
        $otherAccount = Account::factory()->create(['email' => 'shared@example.com']);
        $otherAccountsPassword = $otherAccount->password;

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        expect(Hash::check('new_password_1234', $account->refresh()->password))->toBeTrue();
        expect($otherAccount->refresh()->password)->toBe($otherAccountsPassword);
        Notification::assertNotSentTo($otherAccount, AccountPasswordResetCompleteNotification::class);
    });

    it('rejects a token that has expired', function () {
        Notification::fake();
        $account = Account::factory()->create();
        $originalPassword = $account->password;
        $reset = PasswordReset::factory()->create([
            'email' => $account->email,
            'account_id' => $account->id,
            'expires_at' => now()->subSecond(),
        ]);

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => $reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertNotFound();

        expect($account->refresh()->password)->toBe($originalPassword);
        Notification::assertNothingSent();
    });

    it('rejects a token that cannot be found', function () {
        Notification::fake();

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password_token' => 'unknown-token',
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertNotFound();

        Notification::assertNothingSent();
    });

    it('rejects an invalid new password without consuming the token', function (array $input, string $field, string $message) {
        Notification::fake();
        $account = Account::factory()->create();
        $originalPassword = $account->password;
        $reset = PasswordReset::factory()->create(['email' => $account->email, 'account_id' => $account->id]);

        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), ['password_token' => $reset->token, ...$input])
            ->assertInvalid([$field => $message]);

        expect($account->refresh()->password)->toBe($originalPassword);
        $this->assertModelExists($reset);
        Notification::assertNothingSent();
    })->with([
        'missing password' => [[], 'password', 'The password field is required.'],
        'too short' => [['password' => 'short', 'password_confirm' => 'short'], 'password', 'The password must be at least 12 characters.'],
        'confirmation mismatch' => [['password' => 'new_password_1234', 'password_confirm' => 'different_1234'], 'password_confirm', 'The password confirm and password must match.'],
    ]);

    it('rejects a request without a token', function () {
        $this->patch(route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE), [
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertInvalid(['password_token' => 'The password token field is required.']);
    });
});
