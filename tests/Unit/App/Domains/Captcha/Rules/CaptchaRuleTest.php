<?php

use App\Domains\Captcha\Rules\CaptchaRule;
use App\Domains\Captcha\Validator\CaptchaValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Records the arguments it was called with and returns a fixed verdict.
 */
function recordingCaptchaValidator(bool $passes): CaptchaValidator
{
    return new class($passes) implements CaptchaValidator
    {
        /** @var array<int, array{token: ?string, ip: string}> */
        public array $calls = [];

        public function __construct(private readonly bool $passes) {}

        public function passed(?string $token, string $ip): bool
        {
            $this->calls[] = ['token' => $token, 'ip' => $ip];

            return $this->passes;
        }
    };
}

function captchaRuleFor(CaptchaValidator $captchaValidator): CaptchaRule
{
    $request = Request::create('/register', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']);

    return new CaptchaRule($request, $captchaValidator);
}

it('asks the captcha validator to verify the token from the request IP', function () {
    $captchaValidator = recordingCaptchaValidator(passes: true);

    $validator = Validator::make(
        ['captcha-response' => 'client-token'],
        ['captcha-response' => captchaRuleFor($captchaValidator)],
    );

    expect($validator->passes())->toBeTrue()
        ->and($captchaValidator->calls)->toBe([['token' => 'client-token', 'ip' => '203.0.113.7']]);
});

it('fails with a retry message when the captcha validator rejects the token', function () {
    $validator = Validator::make(
        ['captcha-response' => 'client-token'],
        ['captcha-response' => captchaRuleFor(recordingCaptchaValidator(passes: false))],
    );

    expect($validator->errors()->get('captcha-response'))->toBe(['Captcha failed. Please try again']);
});

it('fails without calling the captcha validator when the token is falsy', function () {
    $captchaValidator = recordingCaptchaValidator(passes: true);

    $validator = Validator::make(
        ['captcha-response' => '0'],
        ['captcha-response' => ['required', captchaRuleFor($captchaValidator)]],
    );

    expect($validator->errors()->get('captcha-response'))->toBe(['Captcha must be completed'])
        ->and($captchaValidator->calls)->toBe([]);
});

it('fails without calling the captcha validator when the token is not a string', function () {
    $captchaValidator = recordingCaptchaValidator(passes: true);

    $validator = Validator::make(
        ['captcha-response' => ['client-token']],
        ['captcha-response' => ['required', captchaRuleFor($captchaValidator)]],
    );

    expect($validator->errors()->get('captcha-response'))->toBe(['Captcha must be completed'])
        ->and($captchaValidator->calls)->toBe([]);
});
