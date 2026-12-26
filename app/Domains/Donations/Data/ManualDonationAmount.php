<?php

namespace App\Domains\Donations\Data;

/**
 * Staff enter the donations that they add by hand in Australian dollars, but donations are stored in US cents. The
 * fixed rate makes this only a rough estimate.
 */
final class ManualDonationAmount
{
    public static function toUsdCents(float $australianDollars): int
    {
        return (int) round($australianDollars * self::rate() * 100);
    }

    public static function toAustralianDollars(int $usdCents): float
    {
        return round($usdCents / self::rate() / 100, 2);
    }

    private static function rate(): float
    {
        return (float) config('donations.aud_to_usd_rate');
    }
}
