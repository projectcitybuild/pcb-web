<?php

namespace App\Domains\Currency\Exceptions;

use RuntimeException;

final class InsufficientCurrencyException extends RuntimeException
{
    public function __construct(
        public readonly int $balance,
        public readonly int $required,
    ) {
        parent::__construct("A balance of $balance is not enough to spend $required");
    }
}
