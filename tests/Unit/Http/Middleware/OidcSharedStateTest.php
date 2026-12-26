<?php

use App\Http\Middleware\OidcSharedState;
use Illuminate\Http\Request;

function sharedRedisOidcConfig(array $overrides = []): void
{
    config([
        'session.driver' => 'redis',
        'session.connection' => 'oidc',
        'cache.default' => 'redis',
        'cache.stores.redis.connection' => 'cache',
        'oidc-server.freshness.redis_connection' => 'oidc',
        'oidc-server.issuer' => 'https://pcb.example',
        'database.redis.oidc' => array_replace(config('database.redis.cache'), ['database' => 2]),
        ...$overrides,
    ]);
}

function oidcSharedStateStatus(): int
{
    return app(OidcSharedState::class)
        ->handle(Request::create('/oauth/authorize'), fn () => response('', 204))
        ->getStatusCode();
}

it('allows a request when sessions and cache share a Redis server', function () {
    sharedRedisOidcConfig();

    expect(oidcSharedStateStatus())->toBe(204);
});

it('fails closed when the shared state is misconfigured', function (array $overrides) {
    sharedRedisOidcConfig($overrides);

    expect(oidcSharedStateStatus())->toBe(503);
})->with([
    'sessions not in Redis' => [['session.driver' => 'array']],
    'cache not in Redis' => [['cache.default' => 'array']],
    'no session connection' => [['session.connection' => null]],
    'freshness on another connection' => [['oidc-server.freshness.redis_connection' => 'default']],
    'no cache connection' => [['cache.stores.redis.connection' => null]],
    'different Redis host' => [['database.redis.oidc.host' => 'other-redis.example']],
    'different Redis port' => [['database.redis.oidc.port' => 6380]],
    'unparseable Redis URL' => [['database.redis.oidc.url' => 'http:///']],
]);

it('requires an HTTPS issuer in production', function (string $issuer, int $expectedStatus) {
    sharedRedisOidcConfig(['oidc-server.issuer' => $issuer]);
    app()->detectEnvironment(fn () => 'production');

    expect(oidcSharedStateStatus())->toBe($expectedStatus);
})->with([
    'http issuer' => ['http://pcb.example', 503],
    'https issuer' => ['https://pcb.example', 204],
]);
