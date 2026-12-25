<?php

namespace App\Domains\Currency\Data;

/**
 * Why a balance changed. Add a case for each new way to receive or spend currency.
 */
enum CurrencySource: string
{
    case STAFF = 'staff';

    // Bought with real money
    case PAYMENT = 'payment';

    // Taken back because the real money was returned
    case PAYMENT_REVERSAL = 'payment_reversal';

    // Spent on a shop item
    case PURCHASE = 'purchase';
    case PURCHASE_REFUND = 'purchase_refund';
}
