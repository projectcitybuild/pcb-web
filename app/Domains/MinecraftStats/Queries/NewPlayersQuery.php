<?php

namespace App\Domains\MinecraftStats\Queries;

use App\Models\MinecraftPlayerSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

final class NewPlayersQuery
{
    /**
     * Players whose first session started within the period, with when that was.
     *
     * A player can exist long before their first recorded session, because old sessions were once deleted and because
     * a ban also creates the player. Such a player is left out, since nobody knows when they really joined.
     *
     * @return Builder Rows of `player_id`, `account_id` and `joined_at`
     */
    public function joinedBetween(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return MinecraftPlayerSession::query()
            ->join('minecraft_players', 'minecraft_players.id', '=', 'minecraft_player_sessions.player_id')
            ->where('minecraft_players.created_at', '>=', $from->subDay()->toDateTimeString())
            ->selectRaw(
                'minecraft_players.id AS player_id, minecraft_players.account_id, '
                    .'MIN(minecraft_player_sessions.starts_at) AS joined_at',
            )
            ->groupBy('minecraft_players.id', 'minecraft_players.account_id', 'minecraft_players.created_at')
            ->havingRaw('joined_at >= ?', [$from->toDateTimeString()])
            ->havingRaw('joined_at < ?', [$until->toDateTimeString()])
            ->havingRaw('joined_at <= minecraft_players.created_at + INTERVAL 1 DAY')
            ->toBase();
    }
}
