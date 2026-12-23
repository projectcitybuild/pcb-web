<?php

namespace App\Core\Data\Exceptions;

use InvalidArgumentException;

/**
 * A given value breaks a rule that only the domain can check.
 *
 * Shown as a validation error on the field when it reaches a request (see bootstrap/app.php).
 */
class InvalidInputException extends InvalidArgumentException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return [$this->field => [$this->getMessage()]];
    }
}
