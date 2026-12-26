<?php

use App\Domains\HoneyPot\Rules\HoneyPotRule;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('aborts with 403 when a bot fills in the honeypot field', function () {
    $validator = Validator::make(['name' => 'Bot Name'], ['name' => new HoneyPotRule]);

    expect(fn () => $validator->passes())
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));
});

it('passes when the honeypot field is left empty', function (array $input) {
    $validator = Validator::make($input, ['name' => new HoneyPotRule]);

    expect($validator->passes())->toBeTrue();
})->with([
    'field omitted' => [[]],
    'field empty' => [['name' => '']],
]);
