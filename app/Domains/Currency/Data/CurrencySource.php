<?php

namespace App\Domains\Currency\Data;

/**
 * Why a balance changed. Add a case for each new way to receive or spend currency.
 */
enum CurrencySource: string
{
    case STAFF = 'staff';
}
