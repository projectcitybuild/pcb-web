<?php

namespace App\Domains\Discord\Services;

use App\Core\Domains\Discord\DiscordSnowflake;
use App\Domains\Discord\Data\DiscordIdentity;
use App\Domains\Discord\Exceptions\DiscordIdentityUnverifiedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Finds out which Discord user is signed in, using Discord's OAuth authorization code flow.
 */
final class DiscordOAuthClient
{
    private const int MAX_USERNAME_LENGTH = 100;

    public function canAuthorize(): bool
    {
        return $this->hasConfig('client_id', 'redirect_uri');
    }

    public function canVerifyIdentity(): bool
    {
        return $this->hasConfig('client_id', 'client_secret', 'redirect_uri');
    }

    public function authorizationUrl(string $state): string
    {
        return 'https://discord.com/oauth2/authorize?'.http_build_query([
            'client_id' => config('services.discord.client_id'),
            'redirect_uri' => config('services.discord.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'identify',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @throws DiscordIdentityUnverifiedException
     */
    public function identityFor(string $authorizationCode): DiscordIdentity
    {
        try {
            $identity = Http::connectTimeout(3)
                ->timeout(10)
                ->withToken($this->accessTokenFor($authorizationCode))
                ->get('https://discord.com/api/users/@me')
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            throw new DiscordIdentityUnverifiedException('Discord could not be reached or refused the request.', previous: $exception);
        }

        $userId = is_array($identity) ? ($identity['id'] ?? null) : null;
        $username = is_array($identity) ? ($identity['username'] ?? null) : null;

        if (
            ! is_string($userId)
            || ! DiscordSnowflake::isValid($userId)
            || ! is_string($username)
            || $username === ''
            || mb_strlen($username) > self::MAX_USERNAME_LENGTH
        ) {
            throw new DiscordIdentityUnverifiedException('Discord sent an invalid identity.');
        }

        return new DiscordIdentity(userId: $userId, username: $username);
    }

    /**
     * @throws ConnectionException
     * @throws RequestException
     * @throws DiscordIdentityUnverifiedException
     */
    private function accessTokenFor(string $authorizationCode): string
    {
        $accessToken = Http::asForm()
            ->connectTimeout(3)
            ->timeout(10)
            ->post('https://discord.com/api/oauth2/token', [
                'client_id' => config('services.discord.client_id'),
                'client_secret' => config('services.discord.client_secret'),
                'grant_type' => 'authorization_code',
                'code' => $authorizationCode,
                'redirect_uri' => config('services.discord.redirect_uri'),
            ])
            ->throw()
            ->json('access_token');

        if (! is_string($accessToken) || $accessToken === '') {
            throw new DiscordIdentityUnverifiedException('Discord did not send an access token.');
        }

        return $accessToken;
    }

    private function hasConfig(string ...$keys): bool
    {
        return array_all($keys, function (string $key): bool {
            $value = config("services.discord.{$key}");

            return is_string($value) && $value !== '';
        });
    }
}
