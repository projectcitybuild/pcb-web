<?php

use Admin9\OidcServer\Authentication\AuthenticationRecord;
use Admin9\OidcServer\Contracts\AuthenticationRecorder;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;

beforeEach(function () {
    $this->formEndpoint = route(RoutesWebFront::FRONT_LOGIN);
    $this->submitEndpoint = route(RoutesWebFront::FRONT_LOGIN_SUBMIT);

    $this->account = Account::factory()
        ->passwordHashed('secret')
        ->create();

    $this->validCredentials = [
        'email' => $this->account->email,
        'password' => 'secret',
    ];
});

it('redirects to account settings if logged in', function () {
    $this->actingAs($this->account)
        ->get($this->formEndpoint)
        ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
});

describe('validation errors', function () {
    it('rejects an incorrect password with a generic message', function () {
        $this->validCredentials['password'] = 'wrong';

        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertInvalid(['error' => 'Email or password is incorrect']);

        $this->assertGuest();
    });

    it('rejects an unknown email with the same generic message', function () {
        $this->post($this->submitEndpoint, ['email' => 'nobody@example.com', 'password' => 'secret'])
            ->assertInvalid(['error' => 'Email or password is incorrect']);

        $this->assertGuest();
    });

    it('limits login attempts to six per minute per IP address', function () {
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->post($this->submitEndpoint, ['email' => $this->account->email, 'password' => 'wrong']);
        }

        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertTooManyRequests();

        $this->assertGuest();
    });

    it('requires an email', function () {
        unset($this->validCredentials['email']);

        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertInvalid(['email']);
    });

    it('requires a password', function () {
        unset($this->validCredentials['password']);

        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertInvalid(['password']);
    });
});

describe('successful login', function () {
    it('starts a session for the account', function () {
        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($this->account);
    });

    it('remembers the account when asked to', function () {
        $this->post($this->submitEndpoint, [...$this->validCredentials, 'remember_me' => 'on'])
            ->assertCookie(auth()->guard('web')->getRecallerName());

        expect($this->account->refresh()->remember_token)->not->toBeNull();
    });

    it('does not remember the account by default', function () {
        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertCookieMissing(auth()->guard('web')->getRecallerName());
    });

    it('clears a stale MFA challenge when signing in to an account without MFA', function () {
        $this->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->post($this->submitEndpoint, $this->validCredentials)
            ->assertSessionMissing(MfaAuthenticated::NEEDS_MFA_KEY);

        $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))->assertOk();
    });

    it('records authentication after a non-mfa login', function () {
        $recorder = Mockery::mock(AuthenticationRecorder::class);
        $recorder->shouldReceive('markAuthenticated')
            ->once()
            ->with('web', Mockery::on(fn (Account $account) => $account->is($this->account)))
            ->andReturn(new AuthenticationRecord(
                'web', Account::class, (string) $this->account->getAuthIdentifier(), now()->timestamp, str_repeat('a', 64),
            ));
        $this->app->instance(AuthenticationRecorder::class, $recorder);

        $this->post($this->submitEndpoint, $this->validCredentials)
            ->assertSessionHasNoErrors()
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_PROFILE);
    });

    it('redirects to original destination', function () {
        $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING))
            ->assertRedirect($this->formEndpoint);

        $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), $this->validCredentials)
            ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING));
    });

    it('continues Discord linking after login', function () {
        config()->set('services.discord.client_id', 'discord-client');
        config()->set('services.discord.client_secret', 'discord-secret');
        config()->set('services.discord.redirect_uri', route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CALLBACK));
        $connectUrl = route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT);

        $this->get($connectUrl)
            ->assertRedirect($this->formEndpoint);

        $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->post($this->submitEndpoint, $this->validCredentials)
            ->assertRedirect($connectUrl);

        $response = $this->get($connectUrl)
            ->assertRedirectContains('https://discord.com/oauth2/authorize?')
            ->assertSessionHas('discord.oauth_state');

        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        expect($query)
            ->toHaveKey('client_id', 'discord-client')
            ->toHaveKey('redirect_uri', route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CALLBACK))
            ->toHaveKey('scope', 'identify')
            ->toHaveKey('state');
    });

    it('redirects to account profile if no original destination', function () {
        $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), $this->validCredentials)
            ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE));
    });

    it('records the login time and IP address', function () {
        $this->travelTo('2026-01-01 12:00:00');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post($this->submitEndpoint, $this->validCredentials)
            ->assertSessionHasNoErrors();

        $this->account->refresh();
        expect($this->account->last_login_ip)->toBe('203.0.113.7')
            ->and($this->account->last_login_at->toDateTimeString())->toBe('2026-01-01 12:00:00');
    });

    it('does not record a login for incorrect credentials', function () {
        $originalLoginAt = $this->account->last_login_at->toDateTimeString();

        $this->post($this->submitEndpoint, ['email' => $this->account->email, 'password' => 'wrong']);

        expect($this->account->refresh()->last_login_at->toDateTimeString())->toBe($originalLoginAt);
    });
});

describe('mfa', function () {
    it('holds an MFA account at the MFA prompt without recording authentication', function () {
        $account = Account::factory()
            ->passwordHashed('secret')
            ->hasFinishedTotp()
            ->create();
        $recorder = Mockery::mock(AuthenticationRecorder::class);
        $recorder->shouldNotReceive('markAuthenticated');
        $this->app->instance(AuthenticationRecorder::class, $recorder);

        $this->post($this->submitEndpoint, [
            'email' => $account->email,
            'password' => 'secret',
        ])->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY);

        $this->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN_MFA);
    });

    it('does not remember an MFA account that only gave its password', function () {
        $account = Account::factory()
            ->passwordHashed('secret')
            ->hasFinishedTotp()
            ->create(['remember_token' => null]);

        $this->post($this->submitEndpoint, [
            'email' => $account->email,
            'password' => 'secret',
            'remember_me' => 'on',
        ])
            ->assertSessionHas(MfaAuthenticated::NEEDS_MFA_KEY)
            ->assertCookieMissing(auth()->guard('web')->getRecallerName());

        expect($account->refresh()->remember_token)->toBeNull();
    });
});
