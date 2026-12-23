<?php

namespace App\Domains\Currency\Exceptions;

use LogicException;

final class CurrencyEntryConflictException extends LogicException
{
    public function __construct(string $idempotencyKey)
    {
        parent::__construct("The idempotency key [$idempotencyKey] was already used for a different transaction");
    }
}
