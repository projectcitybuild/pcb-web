<?php

namespace App\Domains\MinecraftStats\Data;

use Carbon\CarbonInterface;

enum LeaderboardPeriod: string
{
    case ALL_TIME = 'all';
    case THIS_YEAR = 'year';
    case LAST_30_DAYS = '30d';
    case LAST_7_DAYS = '7d';

    public function label(): string
    {
        return match ($this) {
            self::ALL_TIME => 'All time',
            self::THIS_YEAR => 'This year',
            self::LAST_30_DAYS => 'Last 30 days',
            self::LAST_7_DAYS => 'Last 7 days',
        };
    }

    /**
     * The start of the window, or null if the period is unbounded.
     */
    public function startsAt(CarbonInterface $now): ?CarbonInterface
    {
        return match ($this) {
            self::ALL_TIME => null,
            self::THIS_YEAR => $now->copy()->startOfYear(),
            self::LAST_30_DAYS => $now->copy()->subDays(30),
            self::LAST_7_DAYS => $now->copy()->subDays(7),
        };
    }
}
