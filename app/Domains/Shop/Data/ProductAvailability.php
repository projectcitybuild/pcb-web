<?php

namespace App\Domains\Shop\Data;

/**
 * Whether an account can buy a product.
 */
enum ProductAvailability: string
{
    case AVAILABLE = 'available';
    case ALREADY_OWNED = 'already_owned';
    case LIMIT_REACHED = 'limit_reached';

    public function message(): ?string
    {
        return match ($this) {
            self::AVAILABLE => null,
            self::ALREADY_OWNED => 'You already own this',
            self::LIMIT_REACHED => 'You already have the most you can buy',
        };
    }
}
