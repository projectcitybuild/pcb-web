<?php

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

function requestThroughTrustProxies(string $remoteAddr): Request
{
    $request = Request::create(uri: 'http://example.com/foo');
    $request->server->set('REMOTE_ADDR', $remoteAddr);
    $request->headers->set('X-Forwarded-Proto', 'https');

    $forwarded = null;
    (new TrustProxies)->handle($request, function (Request $request) use (&$forwarded) {
        $forwarded = $request;
    });

    return $forwarded;
}

it('trusts the configured internal proxy subnet', function () {
    config(['trusted_proxies.internal' => ['172.18.0.0/16']]);

    expect(requestThroughTrustProxies('172.18.0.5')->isSecure())->toBeTrue();
});

it('does not trust addresses outside the configured internal subnet', function () {
    config(['trusted_proxies.internal' => ['172.18.0.0/16']]);

    expect(requestThroughTrustProxies('172.19.0.5')->isSecure())->toBeFalse();
});

it('still trusts Cloudflare ranges when no internal subnet is configured', function () {
    config(['trusted_proxies.internal' => []]);

    expect(requestThroughTrustProxies('173.245.48.1')->isSecure())->toBeTrue();
});
