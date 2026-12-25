<?php

namespace App\Domains\Cosmetics\Exceptions;

use Exception;
use Illuminate\Contracts\Validation\Validator;

final class InvalidCosmeticException extends Exception
{
    /**
     * @param  array<string, list<string>>  $errors  Messages by field, such as `settings.colors.0`
     */
    private function __construct(public readonly array $errors)
    {
        parent::__construct('The cosmetic is invalid: '.implode(' ', array_merge(...array_values($errors))));
    }

    /**
     * @throws self
     */
    public static function throwIfInvalid(Validator $validator): void
    {
        if ($validator->fails()) {
            throw new self($validator->errors()->messages());
        }
    }
}
