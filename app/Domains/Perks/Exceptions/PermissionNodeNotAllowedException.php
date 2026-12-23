<?php

namespace App\Domains\Perks\Exceptions;

use Exception;

final class PermissionNodeNotAllowedException extends Exception
{
    public function __construct(string $node)
    {
        parent::__construct('Perks are not allowed to grant the permission node ['.$node.']');
    }
}
