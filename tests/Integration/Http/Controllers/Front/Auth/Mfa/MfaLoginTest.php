<?php

namespace Tests\Integration\Http\Controllers\Front\Auth\Mfa;

use Admin9\OidcServer\Authentication\AuthenticationRecord;
use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use App\Domains\Mfa\Google2FAFake;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Support\Facades\Crypt;
use Mockery;
use PragmaRX\Google2FA\Google2FA;

/**
 * @return array{'auth.needs-mfa': string}
 */
function pendingMfaSession(): array
{
    return [MfaAuthenticated::NEEDS_MFA_KEY => 'true'];
}

function expectAuthenticationRecordedFor(Account $account): void
{
    $recorder = Mockery::mock(AuthenticationRecorder::class);
    $recorder->shouldReceive('markAuthenticated')
        ->once()
        ->with('web', Mockery::on(fn (Account $authenticated) => $authenticated->is($account)))
        ->andReturn(new AuthenticationRecord(
            'web', Account::class, (string) $account->getAuthIdentifier(), now()->timestamp, str_repeat('a', 64),
        ));
    app()->instance(AuthenticationRecorder::class, $recorder);
}

function expectNoAuthenticationRecorded(): void
{
    $recorder = Mockery::mock(AuthenticationRecorder::class);
    $recorder->shouldNotReceive('markAuthenticated');
    app()->instance(AuthenticationRecorder::class, $recorder);
}

it('shows the MFA prompt while a challenge is pending', function () {
    $this->actingAs(Account::factory()->hasFinishedTotp()->create())
        ->withSession(pendingMfaSession())
        ->get(route(RoutesWebFront::FRONT_LOGIN_MFA))
        ->assertOk();
});

it('sends an account without a pending challenge to its profile', function () {
    $account = Account::factory()->hasFinishedTotp()->create();

    $this->actingAs($account)
        ->get(route(RoutesWebFront::FRONT_LOGIN_MFA))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => '123456'])
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
});

it('redirects a guest to login', function () {
    $this->get(route(RoutesWebFront::FRONT_LOGIN_MFA))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);
});

it('blocks account pages until the challenge is completed', function () {
    $this->actingAs(Account::factory()->hasFinishedTotp()->create())
        ->withSession(pendingMfaSession())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN_MFA);
});

it('completes the challenge with a valid code and records the code as used', function () {
    $this->freezeTime();
    $account = Account::factory()->hasFinishedTotp()->create([
        'totp_last_used' => intdiv(now()->getTimestamp(), 30) - 10,
    ]);
    expectAuthenticationRecordedFor($account);
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertSessionHasNoErrors()
        ->assertSessionMissing(MfaAuthenticated::NEEDS_MFA_KEY)
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);

    expect($account->refresh()->totp_last_used)->toBe(intdiv(now()->getTimestamp(), 30));
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))->assertOk();
});

it('remembers the account after the challenge only when asked to at login', function (array $login, bool $isRemembered) {
    $account = Account::factory()->passwordHashed('secret')->hasFinishedTotp()->create();
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));
    $recallerName = auth()->guard('web')->getRecallerName();
    $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), ['email' => $account->email, 'password' => 'secret', ...$login]);

    $response = $this->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertSessionHasNoErrors();

    expect($response->getCookie($recallerName) !== null)->toBe($isRemembered);
})->with([
    'asked to' => [['remember_me' => 'on'], true],
    'not asked to' => [[], false],
]);

it('returns to the page originally requested after the challenge', function () {
    $account = Account::factory()->hasFinishedTotp()->create();
    expectAuthenticationRecordedFor($account);
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));

    $this->actingAs($account)
        ->withSession([...pendingMfaSession(), 'url.intended' => '/my/path'])
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertRedirect('/my/path');
});

it('rejects a code that has already been used', function () {
    $this->freezeTime();
    $account = Account::factory()->hasFinishedTotp()->create([
        'totp_last_used' => intdiv(now()->getTimestamp(), 30),
    ]);
    expectNoAuthenticationRecorded();
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertSessionHasErrors(['code' => 'This 2FA code isn\'t valid. Please try again.'])
        ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);
});

it('records the time step of the first code an account uses so it cannot be replayed', function () {
    $this->freezeTime();
    $account = Account::factory()->hasFinishedTotp()->create(['totp_last_used' => null]);
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));
    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertSessionHasNoErrors();
    expect($account->refresh()->totp_last_used)->toBe(intdiv(now()->getTimestamp(), 30));

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertSessionHasErrors(['code' => 'This 2FA code isn\'t valid. Please try again.']);
});

it('rejects an incorrect code', function () {
    $account = Account::factory()->hasFinishedTotp()->create();
    expectNoAuthenticationRecorded();

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => '000000'])
        ->assertSessionHasErrors(['code' => 'This 2FA code isn\'t valid. Please try again.'])
        ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);

    expect($account->refresh()->totp_last_used)->toBeNull();
});

it('rejects a missing or non-numeric code', function (array $input) {
    expectNoAuthenticationRecorded();

    $this->actingAs(Account::factory()->hasFinishedTotp()->create())
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), $input)
        ->assertSessionHasErrors('code')
        ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);
})->with([
    'missing' => [[]],
    'non-numeric' => [['code' => 'abcdef']],
]);

it('limits code attempts to six per minute', function () {
    $account = Account::factory()->hasFinishedTotp()->create();
    $code = app(Google2FA::class)->getCurrentOtp(Crypt::decryptString($account->totp_secret));
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->actingAs($account)
            ->withSession(pendingMfaSession())
            ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => '000000']);
    }

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => $code])
        ->assertTooManyRequests()
        ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);
});

it('accepts the bypass code without decrypting the TOTP secret', function () {
    $this->setTemporaryConfig('auth.totp.bypass', true);
    $this->setTemporaryConfig('app.debug', true);
    $this->app->instance(Google2FA::class, new Google2FAFake);
    $account = Account::factory()->hasFinishedTotp()->create(['totp_secret' => 'invalid-ciphertext']);
    expectAuthenticationRecordedFor($account);

    $this->actingAs($account)
        ->withSession(pendingMfaSession())
        ->post(route(RoutesWebFront::FRONT_LOGIN_MFA_SUBMIT), ['code' => '0000'])
        ->assertSessionMissing(MfaAuthenticated::NEEDS_MFA_KEY)
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
});
