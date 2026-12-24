<?php

namespace App\Domains\AccountDeletion\Rules;

use App\Domains\AccountDeletion\Services\EmailHasher;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Keeps an email address from being taken while a cancelled deletion could still need it back.
 */
final class NotAwaitingDeletion implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && app(EmailHasher::class)->isAwaitingDeletion($value)) {
            $fail('This email address is already in use.');
        }
    }
}
