<?php

namespace App\Domains\Shop\Exceptions;

use App\Domains\Shop\Data\ItemAvailability;
use Exception;

final class ItemUnavailableException extends Exception
{
    public function __construct(
        public readonly ItemAvailability $availability,
    ) {
        parent::__construct($availability->message() ?? '');
    }
}
