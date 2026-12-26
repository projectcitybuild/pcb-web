<?php

use Admin9\OidcServer\Authentication\ReauthenticationChallenge;
use Admin9\OidcServer\Contracts\ReauthenticationHandler;
use App\Core\Support\Passport\OidcReauthenticationHandler;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Http\Request;

it('is the handler the OIDC server uses for reauthentication', function () {
    expect(app(ReauthenticationHandler::class))->toBeInstanceOf(OidcReauthenticationHandler::class);
});

it('redirects to the reauthentication form for the challenge without caching or leaking the URL', function () {
    $challenge = new ReauthenticationChallenge(
        transactionId: 'transaction-id',
        token: 'challenge-token',
        guard: 'web',
        expectedIdentity: null,
        issuedAt: 1_700_000_000,
        expiresAt: 1_700_000_300,
    );

    $response = (new OidcReauthenticationHandler)->redirect(Request::create('/oauth/authorize'), $challenge);

    expect($response->getTargetUrl())->toBe(route(RoutesWebFront::FRONT_OIDC_REAUTH, [
        'transaction' => 'transaction-id',
        'challenge' => 'challenge-token',
    ]))
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('Referrer-Policy'))->toBe('no-referrer');
});
