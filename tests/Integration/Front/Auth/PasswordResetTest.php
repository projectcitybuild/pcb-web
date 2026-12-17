<?php

use App\Core\Utilities\SecureTokenGenerator;
use App\Domains\PasswordReset\Notifications\AccountPasswordResetCompleteNotification;
use App\Domains\PasswordReset\Notifications\AccountPasswordResetNotification;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;

beforeEach(function () {
    $this->requestEndpoint = route(RoutesWebFront::FRONT_PASSWORD_RESET_STORE);
    $this->setPasswordEndpoint = route(RoutesWebFront::FRONT_PASSWORD_RESET_UPDATE);

    $this->account = Account::factory()->create();

    Notification::fake();
});

describe('submit', function () {
    it('returns the same response whether or not the account exists', function () {
        $genericMessage = 'If an account exists for that email address, password reset instructions have been sent.';

        $this->post($this->requestEndpoint, ['email' => $this->account->email])
            ->assertRedirect()
            ->assertSessionHas('success', $genericMessage);

        $this->post($this->requestEndpoint, ['email' => 'missing@foo.bar'])
            ->assertRedirect()
            ->assertSessionHas('success', $genericMessage);
    });

    it('does not send an email or save a token for an unknown account', function () {
        $this->post($this->requestEndpoint, ['email' => 'missing@foo.bar'])
            ->assertRedirect();

        Notification::assertNothingSent();
        $this->assertDatabaseMissing(PasswordReset::tableName(), ['email' => 'missing@foo.bar']);
    });

    it('rejects an invalid email address', function () {
        $this->post($this->requestEndpoint, ['email' => 'not-an-email'])
            ->assertInvalid('email');
    });

    it('sends password reset email', function () {
        Notification::assertNothingSent();

        $this->post($this->requestEndpoint, ['email' => $this->account->email])
            ->assertRedirect();

        Notification::assertSentTo($this->account, AccountPasswordResetNotification::class);
    });

    it('saves an associated token', function () {
        $token = 'token';
        $this->mock(SecureTokenGenerator::class, function (MockInterface $mock) use ($token) {
            $mock->shouldReceive('make')
                ->once()
                ->andReturn($token);
        });

        $this->post($this->requestEndpoint, ['email' => $this->account->email]);

        $this->assertDatabaseHas(PasswordReset::tableName(), [
            'email' => $this->account->email,
            'token' => $token,
            'account_id' => $this->account->id,
        ]);
    });

    it('does not send another email within the resend cooldown', function () {
        $this->post($this->requestEndpoint, ['email' => $this->account->email]);
        $this->post($this->requestEndpoint, ['email' => $this->account->email]);

        Notification::assertSentToTimes($this->account, AccountPasswordResetNotification::class, 1);
        expect(PasswordReset::where('account_id', $this->account->id)->count())->toBe(1);
    });

    it('throttles repeated requests for the same normalized email address', function () {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post($this->requestEndpoint, ['email' => $this->account->email]);
        }

        $this->post($this->requestEndpoint, ['email' => strtoupper(' '.$this->account->email.' ')])
            ->assertStatus(429);
    });

    it('signs the emailed link to expire when the saved token expires', function () {
        $this->post($this->requestEndpoint, ['email' => $this->account->email]);

        $reset = PasswordReset::where('account_id', $this->account->id)->firstOrFail();

        Notification::assertSentTo(
            $this->account,
            AccountPasswordResetNotification::class,
            function (AccountPasswordResetNotification $notification) use ($reset) {
                parse_str(parse_url($notification->toMail($this->account)->actionUrl, PHP_URL_QUERY), $query);

                return (int) $query['expires'] === Carbon::parse($reset->expires_at)->getTimestamp();
            },
        );
    });
});

describe('set new password', function () {
    beforeEach(function () {
        $this->reset = PasswordReset::factory()->create([
            'email' => $this->account->email,
            'account_id' => $this->account->id,
        ]);
    });

    it('rejects an expired token on the reset page', function () {
        $this->reset->update(['expires_at' => now()->subMinute()]);

        $this->get(URL::temporarySignedRoute(
            RoutesWebFront::FRONT_PASSWORD_RESET_EDIT,
            now()->addHour(),
            ['token' => $this->reset->token],
        ))->assertRedirectToRoute(RoutesWebFront::FRONT_PASSWORD_RESET_CREATE);
    });

    it('does not change the password with an expired token', function () {
        $this->reset->update(['expires_at' => now()->subMinute()]);
        $originalPassword = $this->account->password;

        $this->patch($this->setPasswordEndpoint, [
            'password_token' => $this->reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertNotFound();

        expect($this->account->refresh()->password)->toBe($originalPassword);
        Notification::assertNothingSent();
    });

    it('changes the account password', function () {
        $originalPassword = $this->account->password;

        $this->patch($this->setPasswordEndpoint, [
            'password_token' => $this->reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])->assertSessionHasNoErrors();

        $this->account->refresh();

        expect($this->account->password)
            ->not
            ->toBe($originalPassword);
    });

    it('sends password updated email', function () {
        Notification::assertNothingSent();

        $this->patch($this->setPasswordEndpoint, [
            'password_token' => $this->reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ]);

        Notification::assertSentTo($this->account, AccountPasswordResetCompleteNotification::class);
    });

    it('redirects to login page with a message', function () {
        $this->patch($this->setPasswordEndpoint, [
            'password_token' => $this->reset->token,
            'password' => 'new_password_1234',
            'password_confirm' => 'new_password_1234',
        ])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN)
            ->assertSessionHas('success');
    });
});
