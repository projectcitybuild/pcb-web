<?php

namespace App\Domains\MinecraftStats\Data;

enum LeaderboardStat: string
{
    case PLAYTIME = 'playtime';
    case BLOCKS_PLACED = 'blocks_placed';
    case BLOCKS_DESTROYED = 'blocks_destroyed';
    case BLOCKS_TRAVELLED = 'blocks_travelled';

    public function label(): string
    {
        return match ($this) {
            self::PLAYTIME => 'Playtime',
            self::BLOCKS_PLACED => 'Blocks Placed',
            self::BLOCKS_DESTROYED => 'Blocks Destroyed',
            self::BLOCKS_TRAVELLED => 'Blocks Travelled',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PLAYTIME => 'The players who have spent the most time online.',
            self::BLOCKS_PLACED => 'The players hand-placing the most blocks.',
            self::BLOCKS_DESTROYED => 'The players hand-destroying the most blocks.',
            self::BLOCKS_TRAVELLED => 'The players who have explored the furthest.',
        };
    }

    /**
     * The column on the players table that holds the all-time total of this stat.
     */
    public function playerColumn(): string
    {
        return match ($this) {
            self::PLAYTIME => 'play_time',
            self::BLOCKS_PLACED => 'blocks_placed',
            self::BLOCKS_DESTROYED => 'blocks_destroyed',
            self::BLOCKS_TRAVELLED => 'blocks_travelled',
        };
    }

    /**
     * Only playtime is recorded with timestamps (as player sessions), so it is
     * the only stat that can be totalled for a date window. The other stats
     * are only stored as all-time totals.
     */
    public function supportsPeriods(): bool
    {
        return $this === self::PLAYTIME;
    }

    public function formatValue(int $value): string
    {
        return match ($this) {
            self::PLAYTIME => number_format($value / 3600, 1),
            default => number_format($value),
        };
    }

    public function unitLabel(int $value): string
    {
        return match ($this) {
            self::PLAYTIME => 'hours',
            default => str('block')->plural($value)->toString(),
        };
    }
}
