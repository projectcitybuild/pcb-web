<?php

use App\Domains\Captcha\Validator\Adapters\TurntileCaptchaValidator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const TURNSTILE_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

it('passes when Turnstile accepts the token', function () {
    Http::fake([
        TURNSTILE_VERIFY_URL => Http::response(['success' => true, 'hostname' => 'projectcitybuild.com']),
    ]);

    expect((new TurntileCaptchaValidator)->passed('token', '203.0.113.7'))->toBeTrue();
});

it('sends the secret, token and client IP as a form post', function () {
    config(['captcha.keys.secret' => 'turnstile-secret']);
    Http::fake([
        TURNSTILE_VERIFY_URL => Http::response(['success' => true]),
    ]);

    (new TurntileCaptchaValidator)->passed('client-token', '203.0.113.7');

    Http::assertSent(fn (Request $request) => $request->url() === TURNSTILE_VERIFY_URL
        && $request->method() === 'POST'
        && $request->isForm()
        && $request->data() === [
            'secret' => 'turnstile-secret',
            'response' => 'client-token',
            'remoteip' => '203.0.113.7',
        ]);
});

it('fails when Turnstile rejects the token', function () {
    Http::fake([
        TURNSTILE_VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
    ]);

    expect((new TurntileCaptchaValidator)->passed('token', '203.0.113.7'))->toBeFalse();
});

it('fails when the Turnstile response has no success flag', function () {
    Http::fake([
        TURNSTILE_VERIFY_URL => Http::response('Service Unavailable', 503),
    ]);

    expect((new TurntileCaptchaValidator)->passed('token', '203.0.113.7'))->toBeFalse();
});

it('fails without contacting Turnstile when the token is missing', function (?string $token) {
    Http::fake([
        TURNSTILE_VERIFY_URL => Http::response(['success' => true]),
    ]);

    expect((new TurntileCaptchaValidator)->passed($token, '203.0.113.7'))->toBeFalse();

    Http::assertNothingSent();
})->with([
    'null token' => [null],
    'empty token' => [''],
]);
