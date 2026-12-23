<?php

namespace App\Domains\Milestones\Data;

use App\Domains\Milestones\Criteria\AccountAgeCriteria;
use App\Domains\Milestones\Criteria\MilestoneCriteria;
use App\Domains\Milestones\Criteria\PlayerStatCriteria;
use Illuminate\Support\Str;

/**
 * What a milestone measures. To add a type, add a case and its criteria.
 */
enum MilestoneType: string
{
    case ACCOUNT_AGE = 'account_age';
    case PLAY_TIME = 'play_time';
    case BLOCKS_PLACED = 'blocks_placed';

    public function label(): string
    {
        return match ($this) {
            self::ACCOUNT_AGE => 'Account age',
            self::PLAY_TIME => 'Active play time',
            self::BLOCKS_PLACED => 'Blocks placed',
        };
    }

    /**
     * Unit of the threshold, in the singular.
     */
    public function unit(): string
    {
        return match ($this) {
            self::ACCOUNT_AGE => 'year',
            self::PLAY_TIME => 'hour',
            self::BLOCKS_PLACED => 'block',
        };
    }

    public function maxThreshold(): int
    {
        return match ($this) {
            self::ACCOUNT_AGE => 100,
            self::PLAY_TIME => 500_000,
            self::BLOCKS_PLACED => 2_000_000_000,
        };
    }

    /**
     * The threshold with its unit, such as "1,000 blocks".
     */
    public function describe(int $threshold): string
    {
        return number_format($threshold).' '.Str::plural($this->unit(), $threshold);
    }

    public function criteria(): MilestoneCriteria
    {
        return match ($this) {
            self::ACCOUNT_AGE => new AccountAgeCriteria,
            // Play time includes AFK time, which players could otherwise use to reach milestones by idling
            self::PLAY_TIME => new PlayerStatCriteria(stat: 'GREATEST(play_time - afk_time, 0)', amountPerUnit: 3600),
            self::BLOCKS_PLACED => new PlayerStatCriteria(stat: 'blocks_placed'),
        };
    }
}
