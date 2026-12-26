<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Core\Data\JobQueue;
use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\ExternalAccount;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

const DISCORD_TOKEN_URL = 'https://discord.com/api/oauth2/token';
const DISCORD_IDENTITY_URL = 'https://discord.com/api/users/@me';
const DISCORD_REDIRECT_URI = 'https://citybuild.example/account/settings/discord/callback';
const DISCORD_OAUTH_STATE = 'expected-oauth-state';

beforeEach(function () {
    config([
        'audit.console' => true,
        'services.discord.client_id' => 'discord-client-id',
        'services.discord.client_secret' => 'discord-client-secret',
        'services.discord.redirect_uri' => DISCORD_REDIRECT_URI,
    ]);
});

/**
 * @param  array<string, mixed>|null  $identity
 */
function fakeDiscordOAuth(?array $identity = null): void
{
    Http::fake([
        DISCORD_TOKEN_URL => Http::response(['access_token' => 'oauth-access-token']),
        DISCORD_IDENTITY_URL => Http::response($identity ?? ['id' => '123456789012345678', 'username' => 'builder']),
    ]);
}

/**
 * @param  array<string, string>  $query
 */
function discordCallbackUrl(array $query = ['code' => 'authorization-code', 'state' => DISCORD_OAUTH_STATE]): string
{
    return route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CALLBACK, $query);
}

describe('access control', function () {
    it('redirects a guest to login', function (string $method, RoutesWebFront $route) {
        Queue::fake([SyncDiscordRoleJob::class]);

        $this->call($method, route($route))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN);

        Queue::assertNothingPushed();
    })->with([
        'show' => ['GET', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD],
        'connect' => ['GET', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT],
        'callback' => ['GET', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CALLBACK],
        'unlink' => ['DELETE', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK],
        'sync' => ['POST', RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC],
    ]);

    it('redirects an unactivated account to activation without unlinking', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->unactivated()->create();
        $externalAccount = ExternalAccount::factory()->for($account)->create();

        $this->actingAs($account)
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACTIVATE);

        $this->assertModelExists($externalAccount);
        Queue::assertNothingPushed();
    });

    it('redirects an account with a pending MFA challenge to MFA without unlinking', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->hasFinishedTotp()->create();
        $externalAccount = ExternalAccount::factory()->for($account)->create();

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN_MFA);

        $this->assertModelExists($externalAccount);
        Queue::assertNothingPushed();
    });

    it('does not start linking for an account with a pending MFA challenge', function () {
        $account = Account::factory()->hasFinishedTotp()->create();

        $this->actingAs($account)
            ->withSession([MfaAuthenticated::NEEDS_MFA_KEY => 'true'])
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_LOGIN_MFA)
            ->assertSessionMissing('discord.oauth_state');
    });
});

describe('showing the Discord settings page', function () {
    it('shows the linked Discord username with sync and unlink actions', function () {
        $account = Account::factory()->create();
        ExternalAccount::factory()->for($account)->create(['username' => 'linked-builder']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD))
            ->assertOk()
            ->assertSee('linked-builder')
            ->assertSee('Sync roles')
            ->assertSee(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK))
            ->assertDontSee('Link Discord account');
    });

    it('offers to link when the account has no Discord account, ignoring other accounts\' links', function () {
        $account = Account::factory()->create();
        ExternalAccount::factory()->create(['username' => 'someone-else']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD))
            ->assertOk()
            ->assertSee('No Discord account linked')
            ->assertSee(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT))
            ->assertDontSee('someone-else')
            ->assertDontSee('Sync roles');
    });

    it('escapes the Discord username', function () {
        $account = Account::factory()->create();
        ExternalAccount::factory()->for($account)->create(['username' => '<script>alert(1)</script>']);

        $this->actingAs($account)
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false)
            ->assertDontSee('<script>alert(1)</script>', escape: false);
    });
});

describe('starting the OAuth flow', function () {
    it('redirects to Discord authorization with a session-bound state', function () {
        Str::createRandomStringsUsing(fn (): string => 'generated-oauth-state');

        $this->actingAs(Account::factory()->create())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT))
            ->assertRedirect('https://discord.com/oauth2/authorize'
                .'?client_id=discord-client-id'
                .'&redirect_uri=https%3A%2F%2Fcitybuild.example%2Faccount%2Fsettings%2Fdiscord%2Fcallback'
                .'&response_type=code'
                .'&scope=identify'
                .'&state=generated-oauth-state')
            ->assertSessionHas('discord.oauth_state', 'generated-oauth-state');
    });

    it('returns 503 when linking is not configured', function (string $missingKey) {
        config([$missingKey => null]);

        $this->actingAs(Account::factory()->create())
            ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT))
            ->assertServiceUnavailable()
            ->assertSessionMissing('discord.oauth_state');
    })->with([
        'client id' => 'services.discord.client_id',
        'redirect uri' => 'services.discord.redirect_uri',
    ]);
});

describe('completing the OAuth flow', function () {
    it('links the Discord identity after exchanging the code and verifying the identity', function () {
        $this->freezeTime();
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth();
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('success', 'Your Discord account has been linked.')
            ->assertSessionMissing('discord.oauth_state');

        $this->assertDatabaseHas(ExternalAccount::class, [
            'account_id' => $account->id,
            'provider' => ExternalAccount::PROVIDER_DISCORD,
            'provider_user_id' => '123456789012345678',
            'username' => 'builder',
            'verified_at' => now(),
        ]);
        $audit = $account->audits()->where('event', 'connected Discord account')->sole();
        expect($audit->new_values)->toBe([
            'discord_user_id' => '123456789012345678',
            'discord_username' => 'builder',
        ]);
        Http::assertSent(fn (Request $request): bool => $request->url() === DISCORD_TOKEN_URL
            && $request->method() === 'POST'
            && $request->data() === [
                'client_id' => 'discord-client-id',
                'client_secret' => 'discord-client-secret',
                'grant_type' => 'authorization_code',
                'code' => 'authorization-code',
                'redirect_uri' => DISCORD_REDIRECT_URI,
            ]);
        Http::assertSent(fn (Request $request): bool => $request->url() === DISCORD_IDENTITY_URL
            && $request->hasHeader('Authorization', 'Bearer oauth-access-token'));
        Queue::assertPushedOn(
            JobQueue::INTERACTIVE->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
                && $job->accountEvent === 'linked',
        );
    });

    it('re-verifies the already linked identity and refreshes its username', function () {
        $this->freezeTime();
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth(['id' => '123456789012345678', 'username' => 'new-name']);
        $account = Account::factory()->create();
        $externalAccount = ExternalAccount::factory()->for($account)->create([
            'provider_user_id' => '123456789012345678',
            'username' => 'old-name',
            'verified_at' => now()->subYear(),
        ]);

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('success', 'Your Discord account has been linked.');

        $this->assertDatabaseCount(ExternalAccount::class, 1);
        $this->assertDatabaseHas(ExternalAccount::class, [
            'id' => $externalAccount->id,
            'provider_user_id' => '123456789012345678',
            'username' => 'new-name',
            'verified_at' => now(),
        ]);
        $audit = $account->audits()->where('event', 'reverified Discord account')->sole();
        expect($audit->old_values)->toBe(['discord_username' => 'old-name']);
        expect($audit->new_values)->toBe(['discord_username' => 'new-name']);
        Queue::assertPushed(
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
                && $job->accountEvent === 'linked',
        );
    });

    it('rejects a callback whose state does not match the session without contacting Discord', function (array $session) {
        Queue::fake([SyncDiscordRoleJob::class]);
        Http::fake([]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession($session)
            ->get(discordCallbackUrl(['code' => 'authorization-code', 'state' => 'attacker-state']))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord account verification could not be completed. Please try again.');

        Http::assertNothingSent();
        $this->assertDatabaseCount(ExternalAccount::class, 0);
        Queue::assertNothingPushed();
    })->with([
        'different state in session' => [['discord.oauth_state' => DISCORD_OAUTH_STATE]],
        'no flow started' => [[]],
    ]);

    it('rejects a callback whose state or code is not a string without contacting Discord', function (array $query, string $error) {
        Http::fake([]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl($query))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', $error);

        Http::assertNothingSent();
        $this->assertDatabaseCount(ExternalAccount::class, 0);
    })->with([
        'state array' => [
            ['code' => 'authorization-code', 'state' => [DISCORD_OAUTH_STATE]],
            'Discord account verification could not be completed. Please try again.',
        ],
        'code array' => [
            ['code' => ['authorization-code'], 'state' => DISCORD_OAUTH_STATE],
            'Discord did not provide an authorization code. Please try again.',
        ],
    ]);

    it('rejects a replayed callback because the state is single use', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth();
        $account = Account::factory()->create();
        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertSessionHas('success');

        $this->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord account verification could not be completed. Please try again.');

        Http::assertSentCount(2);
    });

    it('reports a cancelled consent without contacting Discord', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        Http::fake([]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl([
                'error' => 'access_denied',
                'error_description' => 'The resource owner or authorization server denied the request',
                'state' => DISCORD_OAUTH_STATE,
            ]))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord account linking was cancelled.');

        Http::assertNothingSent();
        $this->assertDatabaseCount(ExternalAccount::class, 0);
        Queue::assertNothingPushed();
    });

    it('rejects a callback without an authorization code without contacting Discord', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        Http::fake([]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl(['state' => DISCORD_OAUTH_STATE]))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord did not provide an authorization code. Please try again.');

        Http::assertNothingSent();
        $this->assertDatabaseCount(ExternalAccount::class, 0);
        Queue::assertNothingPushed();
    });

    it('returns 503 without contacting Discord when the client secret is not configured', function () {
        config(['services.discord.client_secret' => null]);
        Http::fake([]);

        $this->actingAs(Account::factory()->create())
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertServiceUnavailable();

        Http::assertNothingSent();
        $this->assertDatabaseCount(ExternalAccount::class, 0);
    });

    it('does not link when Discord cannot verify the identity', function (array $responses) {
        Queue::fake([SyncDiscordRoleJob::class]);
        Log::spy();
        Http::fake($responses);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord account verification failed. Please try again later.');

        $this->assertDatabaseCount(ExternalAccount::class, 0);
        Queue::assertNothingPushed();
        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Discord account linking could not verify the remote identity.'
                && $context['account_id'] === $account->id);
    })->with([
        'token exchange rejected' => fn (): array => [
            DISCORD_TOKEN_URL => Http::response(['error' => 'invalid_grant'], 400),
        ],
        'token endpoint unavailable' => fn (): array => [
            DISCORD_TOKEN_URL => Http::response('Service Unavailable', 503),
        ],
        'token endpoint unreachable' => fn (): array => [
            DISCORD_TOKEN_URL => Http::failedConnection(),
        ],
        'token response without access token' => fn (): array => [
            DISCORD_TOKEN_URL => Http::response(['token_type' => 'Bearer']),
        ],
        'identity request rejected' => fn (): array => [
            DISCORD_TOKEN_URL => Http::response(['access_token' => 'oauth-access-token']),
            DISCORD_IDENTITY_URL => Http::response(['message' => '401: Unauthorized'], 401),
        ],
    ]);

    it('does not link an invalid Discord identity', function (array $identity) {
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth($identity);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Discord account verification failed. Please try again later.');

        $this->assertDatabaseCount(ExternalAccount::class, 0);
        Queue::assertNothingPushed();
    })->with([
        'non-snowflake id' => [['id' => '12345', 'username' => 'builder']],
        'numeric id' => [['id' => 123456789012345678, 'username' => 'builder']],
        'missing id' => [['username' => 'builder']],
        'missing username' => [['id' => '123456789012345678']],
        'empty username' => [['id' => '123456789012345678', 'username' => '']],
        'username over 100 characters' => [['id' => '123456789012345678', 'username' => str_repeat('a', 101)]],
    ]);

    it('links a username of exactly 100 multibyte characters', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $username = str_repeat('é', 100);
        fakeDiscordOAuth(['id' => '123456789012345678', 'username' => $username]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertSessionHas('success', 'Your Discord account has been linked.');

        $this->assertDatabaseHas(ExternalAccount::class, [
            'account_id' => $account->id,
            'username' => $username,
        ]);
    });

    it('refuses to link a Discord identity already linked to another account', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth(['id' => '123456789012345678', 'username' => 'builder']);
        $otherLink = ExternalAccount::factory()->create([
            'provider_user_id' => '123456789012345678',
            'username' => 'original-owner',
        ]);
        $account = Account::factory()->create();

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'This Discord account is already linked, or your account already has a different Discord account linked.');

        $this->assertDatabaseCount(ExternalAccount::class, 1);
        $this->assertDatabaseHas(ExternalAccount::class, [
            'id' => $otherLink->id,
            'account_id' => $otherLink->account_id,
            'username' => 'original-owner',
        ]);
        expect($account->audits()->where('event', 'like', '%Discord account')->exists())->toBeFalse();
        Queue::assertNothingPushed();
    });

    it('refuses to replace the Discord identity already linked to the account', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        fakeDiscordOAuth(['id' => '234567890123456789', 'username' => 'second-identity']);
        $account = Account::factory()->create();
        $existingLink = ExternalAccount::factory()->for($account)->create([
            'provider_user_id' => '123456789012345678',
            'username' => 'first-identity',
        ]);

        $this->actingAs($account)
            ->withSession(['discord.oauth_state' => DISCORD_OAUTH_STATE])
            ->get(discordCallbackUrl())
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'This Discord account is already linked, or your account already has a different Discord account linked.');

        $this->assertDatabaseCount(ExternalAccount::class, 1);
        $this->assertDatabaseHas(ExternalAccount::class, [
            'id' => $existingLink->id,
            'provider_user_id' => '123456789012345678',
            'username' => 'first-identity',
        ]);
        expect($account->audits()->where('event', 'like', '%Discord account')->exists())->toBeFalse();
        Queue::assertNothingPushed();
    });
});

describe('unlinking', function () {
    it('removes the link, audits it and queues a role cleanup for that Discord user', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->create();
        $externalAccount = ExternalAccount::factory()->for($account)->create([
            'provider_user_id' => '123456789012345678',
            'username' => 'builder',
        ]);
        $otherLink = ExternalAccount::factory()->create();

        $this->actingAs($account)
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('success', 'Your Discord account has been unlinked.');

        $this->assertModelMissing($externalAccount);
        $this->assertModelExists($otherLink);
        $audit = $account->audits()->where('event', 'disconnected Discord account')->sole();
        expect($audit->old_values)->toBe([
            'discord_user_id' => '123456789012345678',
            'discord_username' => 'builder',
        ]);
        Queue::assertPushedOn(
            JobQueue::INTERACTIVE->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
                && $job->accountEvent === 'disconnected',
        );
    });

    it('reports that nothing was linked without auditing or queueing a sync', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->create();
        $otherLink = ExternalAccount::factory()->create();

        $this->actingAs($account)
            ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('success', 'No Discord account was linked.');

        $this->assertModelExists($otherLink);
        expect($account->audits()->where('event', 'disconnected Discord account')->exists())->toBeFalse();
        Queue::assertNothingPushed();
    });
});

describe('requesting a role sync', function () {
    it('queues a role sync for the linked Discord account', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->create();
        ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('success', 'A Discord role sync has been queued.');

        Queue::assertPushedOn(
            JobQueue::INTERACTIVE->value,
            SyncDiscordRoleJob::class,
            fn (SyncDiscordRoleJob $job): bool => $job->discordUserId === '123456789012345678'
                && $job->accountEvent === null,
        );
    });

    it('does not queue a second sync while one is already pending', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->create();
        ExternalAccount::factory()->for($account)->create(['provider_user_id' => '123456789012345678']);
        $this->actingAs($account)->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC));

        $this->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC))
            ->assertSessionHas('success', 'A Discord role sync has been queued.');

        Queue::assertPushedTimes(SyncDiscordRoleJob::class, 1);
    });

    it('asks the user to link an account first when none is linked', function () {
        Queue::fake([SyncDiscordRoleJob::class]);
        $account = Account::factory()->create();
        ExternalAccount::factory()->create();

        $this->actingAs($account)
            ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC))
            ->assertRedirectToRoute(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)
            ->assertSessionHas('error', 'Link a Discord account before requesting a role sync.');

        Queue::assertNothingPushed();
    });
});
