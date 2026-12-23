<?php

namespace App\Domains\Shop\Exceptions;

use App\Domains\Shop\Data\ProductAvailability;
use Exception;

final class ProductUnavailableException extends Exception
{
    public function __construct(
        public readonly ProductAvailability $availability,
    ) {
        parent::__construct($availability->message() ?? '');
    }
}
