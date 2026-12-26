<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Core\Data\DayRange;
use Illuminate\Support\Facades\DB;

final readonly class NewPlayerFunnelQuery
{
    /**
     * In the order that players are expected to take them.
     */
    private const STEPS = ['joined', 'linked_account', 'returned', 'applied_for_builder_rank', 'set_home'];

    public function __construct(
        private NewPlayersQuery $newPlayers,
    ) {}

    /**
     * How far the players who joined in the range have come since. A step can happen after the range.
     *
     * Nothing forces the order of the steps, so each step has two counts: `reached` is the players who also took
     * every step before it, and `players` is everybody who took it.
     *
     * @return list<array{step: string, reached: int, players: int}>
     */
    public function steps(DayRange $range): array
    {
        $players = DB::query()
            ->fromSub($this->newPlayers->joinedBetween($range->startsAt(), $range->endsAt()), 'new_players')
            ->selectRaw(<<<'SQL'
                1 AS joined,
                EXISTS (
                    SELECT 1 FROM minecraft_player_sessions
                    WHERE minecraft_player_sessions.player_id = new_players.player_id
                    AND DATE(minecraft_player_sessions.starts_at) > DATE(new_players.joined_at)
                ) AS returned,
                account_id IS NOT NULL AS linked_account,
                EXISTS (
                    SELECT 1 FROM minecraft_builder_rank_applications
                    WHERE minecraft_builder_rank_applications.account_id = new_players.account_id
                ) AS applied_for_builder_rank,
                EXISTS (SELECT 1 FROM minecraft_homes WHERE minecraft_homes.player_id = new_players.player_id) AS set_home
                SQL)
            ->get();

        $remaining = $players;
        $steps = [];
        foreach (self::STEPS as $step) {
            $remaining = $remaining->filter(fn (object $player): bool => (bool) $player->{$step});
            $steps[] = [
                'step' => $step,
                'reached' => $remaining->count(),
                'players' => $players->filter(fn (object $player): bool => (bool) $player->{$step})->count(),
            ];
        }

        return $steps;
    }
}
