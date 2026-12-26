<?php

namespace App\Domains\MinecraftPlayers;

use App\Models\MinecraftPlayer;
use Carbon\CarbonInterface;

/**
 * The headline figures shown on a player's public profile.
 */
final class PlayerProfileSummary
{
    /**
     * The earlier of when the player and their linked account were created.
     */
    public function accountAgeStart(MinecraftPlayer $player): ?CarbonInterface
    {
        $playerCreatedAt = $player->created_at;
        $accountCreatedAt = $player->account?->created_at;

        return match (true) {
            $playerCreatedAt === null => $accountCreatedAt,
            $accountCreatedAt === null => $playerCreatedAt,
            $accountCreatedAt->lessThan($playerCreatedAt) => $accountCreatedAt,
            default => $playerCreatedAt,
        };
    }

    /**
     * @param  array<array-key, array{label: string, seconds: int}>  $gameModeBreakdown
     * @return array<string, string>
     */
    public function stats(MinecraftPlayer $player, array $gameModeBreakdown): array
    {
        $favouriteGameMode = collect($gameModeBreakdown)
            ->filter(fn (array $gameMode): bool => $gameMode['seconds'] > 0)
            ->sortByDesc('seconds')
            ->first();
        $sessionCount = (int) $player->sessions;
        $deaths = (int) $player->deaths;
        $kills = (int) $player->player_kills + (int) $player->mob_kills;

        return [
            'sessions' => number_format($sessionCount),
            'playTime' => number_format(intdiv((int) $player->play_time, 3600)).' hrs',
            'afkTime' => number_format(intdiv((int) $player->afk_time, 3600)).' hrs',
            'playerKills' => number_format((int) $player->player_kills),
            'mobKills' => number_format((int) $player->mob_kills),
            'deaths' => number_format($deaths),
            'blocksPlaced' => number_format((int) $player->blocks_placed),
            'blocksDestroyed' => number_format((int) $player->blocks_destroyed),
            'blocksTravelled' => number_format((int) $player->blocks_travelled),
            'averageSession' => $sessionCount > 0
                ? $this->formatDuration(intdiv((int) $player->play_time, $sessionCount))
                : '—',
            'killDeathRatio' => number_format($kills / max(1, $deaths), 2),
            'favouriteGameMode' => $favouriteGameMode['label'] ?? '—',
        ];
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        return match (true) {
            $hours > 0 => "{$hours}h {$minutes}m",
            $minutes > 0 => "{$minutes}m",
            default => "{$seconds}s",
        };
    }
}
