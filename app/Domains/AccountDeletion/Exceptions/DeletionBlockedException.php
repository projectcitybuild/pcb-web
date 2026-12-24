<?php

namespace App\Domains\AccountDeletion\Exceptions;

use Exception;

final class DeletionBlockedException extends Exception
{
    /**
     * @param  list<string>  $blockers
     */
    public function __construct(public readonly array $blockers)
    {
        parent::__construct(implode(' ', $blockers));
    }
}
