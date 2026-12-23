<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Domains\MinecraftStats\Data\LeaderboardStat;
use App\Domains\MinecraftStats\SharedRanking;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class PlayerLeaderboardQuery
{
    /**
     * Ranks players by the given stat. Players with the same total share a rank, and are ordered by who joined first.
     *
     * @param  CarbonInterface|null  $since  Only for playtime, as other stats have no dates
     * @return Collection<int, array{rank: int, player_id: int, value: int, player: MinecraftPlayer|null}>
     */
    public function top(LeaderboardStat $stat, int $limit, ?CarbonInterface $since = null): Collection
    {
        /** @var Collection<int, array{player_id: int, value: int, player: MinecraftPlayer|null}> $totals */
        $totals = $since === null
            ? $this->allTimeTotals($stat, $limit)
            : $this->playtimeTotalsSince($since, $limit);

        $ranks = SharedRanking::ranks($totals->pluck('value'));

        return $totals->map(fn (array $total, int $index): array => ['rank' => $ranks[$index], ...$total]);
    }

    /**
     * @param  Collection<int, int>  $playerIds
     */
    public function averageSessionSeconds(Collection $playerIds, ?CarbonInterface $since = null): float
    {
        return (float) MinecraftPlayerSession::query()
            ->whereIn('player_id', $playerIds)
            ->when($since !== null, fn (Builder $sessions) => $sessions->where('starts_at', '>=', $since))
            ->avg('seconds');
    }

    /**
     * @param  Collection<int, int>  $playerIds
     * @return Collection<int, int> All-time AFK seconds by player ID
     */
    public function afkSeconds(Collection $playerIds): Collection
    {
        return MinecraftPlayer::whereIn('id', $playerIds)->pluck('afk_time', 'id');
    }

    /**
     * @return Collection<int, array{player_id: int, value: int, player: MinecraftPlayer}>
     */
    private function allTimeTotals(LeaderboardStat $stat, int $limit): Collection
    {
        $column = $stat->playerColumn();

        return MinecraftPlayer::query()
            ->select(['id', 'uuid', 'alias', $column])
            ->where($column, '>', 0)
            ->orderByDesc($column)
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->toBase()
            ->map(fn (MinecraftPlayer $player): array => [
                'player_id' => $player->id,
                'value' => (int) $player->getAttribute($column),
                'player' => $player,
            ]);
    }

    /**
     * Totals the length of each player's sessions that started within the window.
     *
     * @return Collection<int, array{player_id: int, value: int, player: MinecraftPlayer|null}>
     */
    private function playtimeTotalsSince(CarbonInterface $since, int $limit): Collection
    {
        return MinecraftPlayerSession::query()
            ->select('player_id')
            ->selectRaw('SUM(seconds) as total_seconds')
            ->where('starts_at', '>=', $since)
            ->groupBy('player_id')
            ->orderByDesc('total_seconds')
            ->orderBy('player_id')
            ->limit($limit)
            ->with('player:id,uuid,alias')
            ->get()
            ->toBase()
            ->map(fn (MinecraftPlayerSession $total): array => [
                'player_id' => (int) $total->player_id,
                'value' => (int) $total->getAttribute('total_seconds'),
                'player' => $total->player,
            ]);
    }
}
