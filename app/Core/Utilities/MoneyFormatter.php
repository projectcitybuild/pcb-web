<?php

namespace App\Core\Utilities;

use Money\Currencies\ISOCurrencies;
use Money\Currency;
use Money\Formatter\IntlMoneyFormatter;
use Money\Money;
use NumberFormatter;

final class MoneyFormatter
{
    /**
     * @param  int  $amount  In the currency's smallest unit, as Stripe gives it
     */
    public static function format(int $amount, string $currency): string
    {
        $formatter = new IntlMoneyFormatter(
            new NumberFormatter('en_US', NumberFormatter::CURRENCY),
            new ISOCurrencies,
        );

        return $formatter->format(new Money($amount, new Currency(strtoupper($currency))));
    }
}
