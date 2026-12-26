<?php

use App\Http\Middleware\RequireServerToken;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * @param  array<string, string>  $headers
 */
function serverTokenRequest(array $headers = [], string $remoteAddress = '203.0.113.7'): Request
{
    $request = Request::create(uri: 'http://api.localhost/v3/server/test', server: ['REMOTE_ADDR' => $remoteAddress]);
    $request->headers->add($headers);

    return $request;
}

/**
 * Runs the middleware and returns the request passed to the next handler, or null if it was not called.
 */
function passThroughRequireServerToken(Request $request): ?Request
{
    $forwarded = null;

    (new RequireServerToken)->handle($request, function (Request $request) use (&$forwarded) {
        $forwarded = $request;

        return response('ok');
    });

    return $forwarded;
}

function expectHttpException(Closure $callback, int $status, string $message = ''): void
{
    expect($callback)->toThrow(function (HttpException $exception) use ($status, $message) {
        expect($exception->getStatusCode())->toBe($status)
            ->and($exception->getMessage())->toBe($message);
    });
}

it('rejects a request without an Authorization header with 401', function () {
    expectHttpException(fn () => passThroughRequireServerToken(serverTokenRequest()), 401);
});

it('rejects an Authorization header that is not a bearer token with 401', function (string $header) {
    $request = serverTokenRequest(['Authorization' => $header]);

    expectHttpException(
        fn () => passThroughRequireServerToken($request),
        401,
        'Invalid authorization header. Must be a bearer token',
    );
})->with([
    'no scheme' => ['invalid'],
    'scheme without token' => ['Bearer'],
    'empty header' => [''],
    'basic credentials' => ['Basic dXNlcjpwYXNz'],
    'bearer embedded in another scheme' => ['Basic Bearer real-server-token'],
    'bearer as part of a longer word' => ['NotBearer real-server-token'],
    'more than one token' => ['Bearer real-server-token extra'],
]);

it('rejects a bearer token that matches no server token with 401', function () {
    ServerToken::factory()->create(['token' => 'real-server-token']);
    $request = serverTokenRequest(['Authorization' => 'Bearer guessed-token']);

    expectHttpException(fn () => passThroughRequireServerToken($request), 401);
});

it('rejects a request whose client IP cannot be determined with 401', function () {
    ServerToken::factory()->create(['token' => 'real-server-token']);
    $request = serverTokenRequest(['Authorization' => 'Bearer real-server-token'], remoteAddress: '');

    expectHttpException(fn () => passThroughRequireServerToken($request), 401, 'Could not determine IP address');
});

it('rejects a client IP outside the token allow list with 403', function (string $allowedIps) {
    ServerToken::factory()->create(['token' => 'real-server-token', 'allowed_ips' => $allowedIps]);
    $request = serverTokenRequest(['Authorization' => 'Bearer real-server-token'], remoteAddress: '192.168.0.2');

    expectHttpException(fn () => passThroughRequireServerToken($request), 403, 'IP address is not whitelisted');
})->with([
    'single allowed IP' => ['192.168.0.1'],
    'list of allowed IPs' => ['192.168.0.1,192.168.1.1'],
]);

it('allows a client IP on the token allow list', function (string $allowedIps, string $clientIp) {
    ServerToken::factory()->create(['token' => 'real-server-token', 'allowed_ips' => $allowedIps]);
    $request = serverTokenRequest(['Authorization' => 'Bearer real-server-token'], remoteAddress: $clientIp);

    expect(passThroughRequireServerToken($request))->toBe($request);
})->with([
    'single allowed IP' => ['192.168.0.1', '192.168.0.1'],
    'second IP in the list' => ['192.168.0.1,192.168.1.1', '192.168.1.1'],
    'IP in a list with spaces after commas' => ['192.168.0.1, 192.168.1.1', '192.168.1.1'],
]);

it('accepts the bearer scheme in any letter case', function () {
    ServerToken::factory()->create(['token' => 'real-server-token']);
    $request = serverTokenRequest(['Authorization' => 'bearer real-server-token']);

    expect(passThroughRequireServerToken($request))->toBe($request);
});

it('passes the request on and records the authenticated server when the token matches', function () {
    $server = Server::factory()->create();
    ServerToken::factory()->create(['token' => 'real-server-token', 'server_id' => $server->id]);
    $request = serverTokenRequest(['Authorization' => 'Bearer real-server-token']);

    $forwarded = passThroughRequireServerToken($request);

    expect($forwarded)->toBe($request)
        ->and($forwarded->attributes->get(RequireServerToken::SERVER_ID_ATTRIBUTE))->toBe($server->id);
});
