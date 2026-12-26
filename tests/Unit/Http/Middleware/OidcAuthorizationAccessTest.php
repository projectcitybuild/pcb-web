<?php

use App\Http\Middleware\MfaAuthenticated;
use App\Http\Middleware\OidcAuthorizationAccess;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

const VALID_PKCE_QUERY = 'response_type=code&client_id=1&code_challenge=challenge&code_challenge_method=S256';

function oidcAuthorizationRequest(string $method, string $query, array $session = []): Request
{
    $request = Request::create('/oauth/authorize?'.$query, $method);
    $store = app('session.store');
    foreach ($session as $key => $value) {
        $store->put($key, $value);
    }
    $request->setLaravelSession($store);

    return $request;
}

function passThroughOidcAuthorizationAccess(Request $request): Response
{
    return (new OidcAuthorizationAccess)->handle($request, fn () => response('passed', 204));
}

describe('PKCE', function () {
    it('rejects an authorization code request without an S256 challenge', function (string $query) {
        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', $query));

        expect($response->getStatusCode())->toBe(400)
            ->and(json_decode($response->getContent(), true))->toBe([
                'error' => 'invalid_request',
                'error_description' => 'Authorization code requests require a PKCE S256 challenge.',
            ]);
    })->with([
        'no challenge' => ['response_type=code&code_challenge_method=S256'],
        'empty challenge' => ['response_type=code&code_challenge=&code_challenge_method=S256'],
        'array challenge' => ['response_type=code&code_challenge[]=x&code_challenge_method=S256'],
        'plain method' => ['response_type=code&code_challenge=challenge&code_challenge_method=plain'],
        'no method' => ['response_type=code&code_challenge=challenge'],
    ]);

    it('lets a guest with an S256 challenge through', function () {
        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', VALID_PKCE_QUERY));

        expect($response->getStatusCode())->toBe(204);
    });

    it('only checks the challenge on code requests', function () {
        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', 'response_type=token'));

        expect($response->getStatusCode())->toBe(204);
    });
});

describe('signed-in accounts', function () {
    it('lets an activated account without pending MFA through', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create());

        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', VALID_PKCE_QUERY));

        expect($response->getStatusCode())->toBe(204);
    });

    it('sends an unactivated account to activation and resumes the authorization afterwards', function () {
        $this->actingAs(Account::factory()->unactivated()->create());
        $request = oidcAuthorizationRequest('GET', VALID_PKCE_QUERY);

        $response = passThroughOidcAuthorizationAccess($request);

        expect($response->getTargetUrl())->toBe(route(RoutesWebFront::FRONT_ACTIVATE))
            ->and($request->session()->get('url.intended'))->toBe('http://localhost/oauth/authorize?client_id=1&code_challenge=challenge&code_challenge_method=S256&response_type=code');
    });

    it('sends an account with pending MFA to the MFA prompt and resumes the authorization afterwards', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create());
        $request = oidcAuthorizationRequest('GET', VALID_PKCE_QUERY, [MfaAuthenticated::NEEDS_MFA_KEY => 'true']);

        $response = passThroughOidcAuthorizationAccess($request);

        expect($response->getTargetUrl())->toBe(route(RoutesWebFront::FRONT_LOGIN_MFA))
            ->and($request->session()->get('url.intended'))->toBe('http://localhost/oauth/authorize?client_id=1&code_challenge=challenge&code_challenge_method=S256&response_type=code');
    });

    it('forbids approving an authorization while MFA is pending', function () {
        $this->actingAs(Account::factory()->hasFinishedTotp()->create());
        $request = oidcAuthorizationRequest('POST', '', [MfaAuthenticated::NEEDS_MFA_KEY => 'true']);

        expect(fn () => passThroughOidcAuthorizationAccess($request))
            ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));
    });

    it('refuses an MFA account while the TOTP bypass is enabled', function () {
        $this->setTemporaryConfig('auth.totp.bypass', true);
        $this->actingAs(Account::factory()->hasFinishedTotp()->create());

        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', VALID_PKCE_QUERY));

        expect($response->getStatusCode())->toBe(503)
            ->and(json_decode($response->getContent(), true)['error'])->toBe('temporarily_unavailable');
    });

    it('lets an account without MFA through while the TOTP bypass is enabled', function () {
        $this->setTemporaryConfig('auth.totp.bypass', true);
        $this->actingAs(Account::factory()->create());

        $response = passThroughOidcAuthorizationAccess(oidcAuthorizationRequest('GET', VALID_PKCE_QUERY));

        expect($response->getStatusCode())->toBe(204);
    });
});
