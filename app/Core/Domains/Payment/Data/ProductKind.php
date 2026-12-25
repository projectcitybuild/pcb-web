<?php

namespace App\Core\Domains\Payment\Data;

/**
 * Decides which domain fulfils a payment for a product.
 */
enum ProductKind: string
{
    case DONATION = 'donation';
    case CURRENCY = 'currency';
}
