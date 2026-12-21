<?php

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

function requestThroughTrustProxies(string $remoteAddr): Request
{
    $request = Request::create(uri: 'http://example.com/foo');
    $request->server->set('REMOTE_ADDR', $remoteAddr);
    $request->headers->set('X-Forwarded-Proto', 'https');
    $request->headers->set('X-Forwarded-For', '198.51.100.23');

    $forwarded = null;
    (new TrustProxies)->handle($request, function (Request $request) use (&$forwarded) {
        $forwarded = $request;
    });

    return $forwarded;
}

it('trusts forwarded headers from the configured internal proxy subnet', function () {
    config(['trusted_proxies.internal' => ['172.18.0.0/16']]);

    $request = requestThroughTrustProxies('172.18.0.5');

    expect($request->isSecure())->toBeTrue()
        ->and($request->ip())->toBe('198.51.100.23');
});

it('ignores forwarded headers from addresses outside the trusted ranges', function () {
    config(['trusted_proxies.internal' => ['172.18.0.0/16']]);

    $request = requestThroughTrustProxies('172.19.0.5');

    expect($request->isSecure())->toBeFalse()
        ->and($request->ip())->toBe('172.19.0.5');
});

it('still trusts forwarded headers from Cloudflare ranges when no internal subnet is configured', function () {
    config(['trusted_proxies.internal' => []]);

    $request = requestThroughTrustProxies('173.245.48.1');

    expect($request->isSecure())->toBeTrue()
        ->and($request->ip())->toBe('198.51.100.23');
});
