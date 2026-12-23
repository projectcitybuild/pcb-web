<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Domains\MinecraftStats\SharedRanking;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftVote;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class VoteLeaderboardQuery
{
    /**
     * Ranks players by vote count. Players with the same number of votes share a rank, and are ordered by who
     * reached that total first.
     *
     * @return Collection<int, array{rank: int, vote_count: int, player: MinecraftPlayer|null}>
     */
    public function top(int $limit, ?CarbonInterface $since = null, ?CarbonInterface $until = null): Collection
    {
        $totals = MinecraftVote::query()
            ->select('player_id')
            ->selectRaw('COUNT(*) as vote_count')
            ->selectRaw('MAX(voted_at) as last_voted_at')
            ->when($since !== null, fn (Builder $votes) => $votes->where('voted_at', '>=', $since))
            ->when($until !== null, fn (Builder $votes) => $votes->where('voted_at', '<', $until))
            ->groupBy('player_id')
            ->orderByDesc('vote_count')
            ->orderBy('last_voted_at')
            ->orderBy('player_id')
            ->limit($limit)
            ->with('player:id,uuid,alias')
            ->get()
            ->toBase()
            ->map(fn (MinecraftVote $total): array => [
                'vote_count' => (int) $total->getAttribute('vote_count'),
                'player' => $total->player,
            ]);
        $ranks = SharedRanking::ranks($totals->pluck('vote_count'));

        return $totals->map(fn (array $total, int $index): array => ['rank' => $ranks[$index], ...$total]);
    }

    /**
     * @return array{rank: int|null, vote_count: int}
     */
    public function standingFor(MinecraftPlayer $player, ?CarbonInterface $since = null): array
    {
        $votesInPeriod = fn () => MinecraftVote::query()
            ->when($since !== null, fn (Builder $votes) => $votes->where('voted_at', '>=', $since));

        $voteCount = $votesInPeriod()->where('player_id', $player->id)->count();

        if ($voteCount === 0) {
            return ['rank' => null, 'vote_count' => 0];
        }

        $playersWithMoreVotes = DB::query()
            ->fromSub(
                $votesInPeriod()
                    ->select('player_id')
                    ->groupBy('player_id')
                    ->havingRaw('COUNT(*) > ?', [$voteCount]),
                'players_ahead',
            )
            ->count();

        return ['rank' => $playersWithMoreVotes + 1, 'vote_count' => $voteCount];
    }
}
