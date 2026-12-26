<?php

use Admin9\OidcServer\Authentication\AuthenticationRecord;
use Admin9\OidcServer\Authentication\ReauthenticationChallenge;
use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use Admin9\OidcServer\Contracts\ReauthenticationService;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;

function reauthChallenge(?Account $expectedAccount = null): ReauthenticationChallenge
{
    return new ReauthenticationChallenge(
        transactionId: 'transaction-id',
        token: 'challenge-token',
        guard: 'web',
        expectedIdentity: $expectedAccount === null
            ? null
            : ['web', Account::class, (string) $expectedAccount->getAuthIdentifier()],
        issuedAt: now()->timestamp,
        expiresAt: now()->addMinutes(5)->timestamp,
    );
}

/**
 * Binds the OIDC package's reauthentication service, whose real implementation needs shared Redis state.
 */
function bindReauthenticationService(ReauthenticationChallenge $challenge, bool $expectCompletion): void
{
    $reauthentication = Mockery::mock(ReauthenticationService::class);
    $reauthentication->shouldReceive('challenge')
        ->with(Mockery::any(), $challenge->transactionId, $challenge->token)
        ->andReturn($challenge);

    if ($expectCompletion) {
        $reauthentication->shouldReceive('complete')
            ->once()
            ->with(Mockery::any(), $challenge)
            ->andReturn(redirect('/oauth/authorize/continue'));
    } else {
        $reauthentication->shouldNotReceive('complete');
    }

    app()->instance(ReauthenticationService::class, $reauthentication);
}

function bindAuthenticationRecorder(?Account $expectedAccount, ReauthenticationChallenge $challenge): void
{
    $recorder = Mockery::mock(AuthenticationRecorder::class);

    if ($expectedAccount === null) {
        $recorder->shouldNotReceive('markAuthenticated');
    } else {
        $recorder->shouldReceive('markAuthenticated')
            ->once()
            ->with('web', Mockery::on(fn (Account $authenticated) => $authenticated->is($expectedAccount)), null, $challenge)
            ->andReturn(new AuthenticationRecord(
                'web', Account::class, (string) $expectedAccount->getAuthIdentifier(), now()->timestamp, str_repeat('a', 64),
            ));
    }

    app()->instance(AuthenticationRecorder::class, $recorder);
}

function submitReauthentication(array $input): TestResponse
{
    return test()->post(route(RoutesWebFront::FRONT_OIDC_REAUTH_SUBMIT), [
        'transaction' => 'transaction-id',
        'challenge' => 'challenge-token',
        ...$input,
    ]);
}

describe('form', function () {
    it('asks for credentials without caching the page or leaking the URL', function () {
        bindReauthenticationService(reauthChallenge(), expectCompletion: false);

        $this->get(route(RoutesWebFront::FRONT_OIDC_REAUTH, ['transaction' => 'transaction-id', 'challenge' => 'challenge-token']))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('name="password"', escape: false)
            ->assertDontSee('name="code"', escape: false)
            ->assertSee('value="challenge-token"', escape: false)
            ->assertSee('value="transaction-id"', escape: false);
    });

    it('prefills the signed-in account email', function () {
        bindReauthenticationService(reauthChallenge(), expectCompletion: false);
        $account = Account::factory()->create(['email' => 'signed-in@example.com']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_OIDC_REAUTH, ['transaction' => 'transaction-id', 'challenge' => 'challenge-token']))
            ->assertOk()
            ->assertSee('value="signed-in@example.com"', escape: false);
    });

    it('asks for a TOTP code while MFA is pending', function () {
        bindReauthenticationService(reauthChallenge(), expectCompletion: false);

        $this->actingAs(Account::factory()->hasFinishedTotp()->create())
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->get(route(RoutesWebFront::FRONT_OIDC_REAUTH, ['transaction' => 'transaction-id', 'challenge' => 'challenge-token']))
            ->assertOk()
            ->assertSee('name="code"', escape: false)
            ->assertDontSee('name="password"', escape: false);
    });

    it('escapes the challenge parameters it echoes back', function () {
        $challenge = new ReauthenticationChallenge(
            transactionId: '"><script>alert(1)</script>',
            token: 'challenge-token',
            guard: 'web',
            expectedIdentity: null,
            issuedAt: now()->timestamp,
            expiresAt: now()->addMinutes(5)->timestamp,
        );
        bindReauthenticationService($challenge, expectCompletion: false);

        $this->get(route(RoutesWebFront::FRONT_OIDC_REAUTH, ['transaction' => $challenge->transactionId, 'challenge' => 'challenge-token']))
            ->assertOk()
            ->assertSee('&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
            ->assertDontSee('"><script>alert(1)</script>', escape: false);
    });
});

describe('password step', function () {
    it('completes the challenge for an account without MFA', function () {
        $account = Account::factory()->passwordHashed('secret')->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: true);
        bindAuthenticationRecorder($account, $challenge);

        submitReauthentication(['email' => $account->email, 'password' => 'secret'])
            ->assertRedirect('/oauth/authorize/continue');

        $this->assertAuthenticatedAs($account);
    });

    it('completes the challenge when the account is the one the client expects', function () {
        $account = Account::factory()->passwordHashed('secret')->create();
        $challenge = reauthChallenge(expectedAccount: $account);
        bindReauthenticationService($challenge, expectCompletion: true);
        bindAuthenticationRecorder($account, $challenge);

        submitReauthentication(['email' => $account->email, 'password' => 'secret'])
            ->assertRedirect('/oauth/authorize/continue');
    });

    it('refuses a different account from the one the client expects', function () {
        $expectedAccount = Account::factory()->passwordHashed('secret')->create();
        $otherAccount = Account::factory()->passwordHashed('secret')->create();
        $challenge = reauthChallenge(expectedAccount: $expectedAccount);
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        submitReauthentication(['email' => $otherAccount->email, 'password' => 'secret'])
            ->assertSessionHasErrors(['password' => 'Email or password is incorrect.']);

        $this->assertGuest();
    });

    it('refuses an incorrect password', function () {
        $account = Account::factory()->passwordHashed('secret')->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        submitReauthentication(['email' => $account->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['password' => 'Email or password is incorrect.']);

        $this->assertGuest();
    });

    it('refuses an unknown email with the same message', function () {
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        submitReauthentication(['email' => 'nobody@example.com', 'password' => 'secret'])
            ->assertSessionHasErrors(['password' => 'Email or password is incorrect.']);

        $this->assertGuest();
    });

    it('requires an email and password', function () {
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        submitReauthentication([])
            ->assertSessionHasErrors(['email', 'password']);
    });

    it('sends an unactivated account to activation and resumes the challenge afterwards', function () {
        $account = Account::factory()->passwordHashed('secret')->unactivated()->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        submitReauthentication(['email' => $account->email, 'password' => 'secret'])
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACTIVATE)
            ->assertSessionHas('url.intended', route(RoutesWebFront::FRONT_OIDC_REAUTH, [
                'transaction' => 'transaction-id',
                'challenge' => 'challenge-token',
            ]));
    });

    it('limits attempts to six per minute', function () {
        $account = Account::factory()->passwordHashed('secret')->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);
        for ($attempt = 0; $attempt < 6; $attempt++) {
            submitReauthentication(['email' => $account->email, 'password' => 'wrong']);
        }

        submitReauthentication(['email' => $account->email, 'password' => 'secret'])
            ->assertTooManyRequests();

        $this->assertGuest();
    });
});

describe('TOTP step', function () {
    it('does not complete the challenge until a valid TOTP code is given', function () {
        $this->freezeTime();
        $account = Account::factory()->passwordHashed('secret')->hasFinishedTotp()->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: true);
        bindAuthenticationRecorder($account, $challenge);

        submitReauthentication(['email' => $account->email, 'password' => 'secret'])
            ->assertOk()
            ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY)
            ->assertSee('name="code"', escape: false);

        $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));
        submitReauthentication(['code' => $code])
            ->assertRedirect('/oauth/authorize/continue')
            ->assertSessionMissing(MfaAuthenticated::NEEDS_MFA_KEY);

        expect($account->refresh()->totp_last_used)->toBe(intdiv(now()->getTimestamp(), 30));
    });

    it('rejects an incorrect code and keeps MFA pending', function () {
        $account = Account::factory()->hasFinishedTotp()->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true']);
        submitReauthentication(['code' => '000000'])
            ->assertSessionHasErrors(['code' => 'This 2FA code is not valid. Please try again.'])
            ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);
    });

    it('rejects a code that is not six digits', function (string $code) {
        $account = Account::factory()->hasFinishedTotp()->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true']);
        submitReauthentication(['code' => $code])
            ->assertSessionHasErrors('code');
    })->with(['12345', 'abcdef', '1234567']);

    it('forbids the TOTP step for an account without TOTP enabled', function () {
        $account = Account::factory()->create();
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true']);
        submitReauthentication(['code' => '123456'])
            ->assertForbidden();
    });

    it('forbids the TOTP step without a signed-in account', function () {
        $challenge = reauthChallenge();
        bindReauthenticationService($challenge, expectCompletion: false);
        bindAuthenticationRecorder(null, $challenge);

        $this->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true']);
        submitReauthentication(['code' => '123456'])
            ->assertForbidden();
    });
});
